<?php

namespace App\Services;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorService
{
    public const TOTP_WINDOW = 1;

    public const EXPIRED_LOOKBACK_SLICES = 10;

    public const RECOVERY_CODE_COUNT = 8;

    public const CHALLENGE_TTL_MINUTES = 5;

    private Google2FA $google2fa;

    public function __construct(?Google2FA $google2fa = null)
    {
        $this->google2fa = $google2fa ?? new Google2FA();
    }

    /**
     * Hasilkan secret Base32 baru untuk Google Authenticator.
     */
    public function generateSecret(): string
    {
        return $this->google2fa->generateSecretKey();
    }

    /**
     * Bangun URI otpauth:// untuk dipindai oleh aplikasi Authenticator.
     */
    public function getOtpAuthUrl(User $user, string $secret): string
    {
        $issuer = (string) config('app.name', 'Invenio');
        $holder = $user->email ?: ($user->nim ?: (string) $user->id);

        return $this->google2fa->getQRCodeUrl($issuer, $holder, $secret);
    }

    /**
     * Render QR Code menjadi string SVG secara lokal tanpa layanan eksternal atau GD/Imagick.
     */
    public function generateQrSvg(string $otpAuthUrl, int $size = 220): string
    {
        $renderer = new ImageRenderer(
            new RendererStyle($size, 1),
            new SvgImageBackEnd()
        );

        return (new Writer($renderer))->writeString($otpAuthUrl);
    }

    /**
     * Konversi SVG menjadi Data URI siap tampil pada tag <img>.
     */
    public function generateQrDataUri(string $qrSvg): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode($qrSvg);
    }

    /**
     * Hitung time-slice 30 detik saat ini berbasis waktu Laravel (mendukung Carbon test time travel).
     */
    public function currentSlice(): int
    {
        return (int) floor(now()->timestamp / 30);
    }

    /**
     * Verifikasi kode TOTP 6 digit sekaligus mendeteksi replay attack dan kode kedaluwarsa.
     *
     * @return array{status: 'valid'|'replay'|'expired'|'invalid', slice: int|null}
     */
    public function verifyTotpForUser(User $user, string $code): array
    {
        $normalized = $this->normalizeCode($code);

        if (! preg_match('/^\d{6}$/', $normalized)) {
            return ['status' => 'invalid', 'slice' => null];
        }

        $secret = $user->two_factor_secret;
        if (! is_string($secret) || $secret === '') {
            return ['status' => 'invalid', 'slice' => null];
        }

        $currentSlice = $this->currentSlice();
        $startSlice = $currentSlice - self::TOTP_WINDOW;
        $endSlice = $currentSlice + self::TOTP_WINDOW;

        for ($slice = $startSlice; $slice <= $endSlice; $slice++) {
            $expected = $this->google2fa->oathTotp($secret, $slice);
            if (hash_equals($expected, $normalized)) {
                if (
                    $user->two_factor_last_used_slice !== null
                    && $slice <= (int) $user->two_factor_last_used_slice
                ) {
                    return ['status' => 'replay', 'slice' => $slice];
                }

                return ['status' => 'valid', 'slice' => $slice];
            }
        }

        // Periksa apakah kode pernah valid pada beberapa blok waktu sebelumnya (kedaluwarsa)
        for ($slice = $startSlice - 1; $slice >= $currentSlice - self::EXPIRED_LOOKBACK_SLICES; $slice--) {
            $expected = $this->google2fa->oathTotp($secret, $slice);
            if (hash_equals($expected, $normalized)) {
                return ['status' => 'expired', 'slice' => $slice];
            }
        }

        return ['status' => 'invalid', 'slice' => null];
    }

    /**
     * Hasilkan daftar recovery codes sekali pakai beserta versi hash untuk disimpan di database.
     *
     * @return array{plain: list<string>, hashed: list<string>}
     */
    public function generateRecoveryCodes(int $count = self::RECOVERY_CODE_COUNT): array
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        $plain = [];
        $hashed = [];

        for ($i = 0; $i < $count; $i++) {
            $segmentA = '';
            $segmentB = '';

            for ($j = 0; $j < 4; $j++) {
                $segmentA .= $alphabet[random_int(0, $maxIndex)];
                $segmentB .= $alphabet[random_int(0, $maxIndex)];
            }

            $code = $segmentA . '-' . $segmentB;
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }

        return [
            'plain' => $plain,
            'hashed' => $hashed,
        ];
    }

    /**
     * Verifikasi dan hapus recovery code yang dipakai (sekali pakai).
     */
    public function consumeRecoveryCode(User $user, string $inputCode): bool
    {
        $storedHashes = $user->two_factor_recovery_codes;
        if (! is_array($storedHashes) || empty($storedHashes)) {
            return false;
        }

        $candidates = $this->buildRecoveryCodeCandidates($inputCode);

        foreach ($storedHashes as $index => $hashedCode) {
            if (! is_string($hashedCode) || $hashedCode === '') {
                continue;
            }

            foreach ($candidates as $candidate) {
                if (Hash::check($candidate, $hashedCode)) {
                    unset($storedHashes[$index]);
                    $user->two_factor_recovery_codes = array_values($storedHashes);
                    $user->save();

                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Normalisasi input kode OTP.
     */
    public function normalizeCode(string $code): string
    {
        return (string) preg_replace('/\s+/', '', trim($code));
    }

    /**
     * Bangun kandidat format recovery code (dengan atau tanpa tanda hubung).
     *
     * @return list<string>
     */
    private function buildRecoveryCodeCandidates(string $inputCode): array
    {
        $upper = strtoupper(trim($inputCode));
        $compact = (string) preg_replace('/[\s-]+/', '', $upper);

        $candidates = [$upper];

        if (strlen($compact) === 8) {
            $dashed = substr($compact, 0, 4) . '-' . substr($compact, 4, 4);
            if (! in_array($dashed, $candidates, true)) {
                $candidates[] = $dashed;
            }
        }

        return $candidates;
    }
}
