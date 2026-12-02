<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConfirmTwoFactorRequest;
use App\Http\Requests\Auth\DisableTwoFactorRequest;
use App\Http\Requests\Auth\VerifyTwoFactorRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\HoneypotLogService;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

class TwoFactorController extends Controller
{
    public function __construct(
        private readonly TwoFactorService $twoFactorService,
        private readonly HoneypotLogService $honeypotLogger,
    ) {}

    /**
     * Dapatkan status aktivasi 2FA pengguna yang sedang terautentikasi.
     */
    public function status(Request $request): JsonResponse
    {
        $user = $request->user();

        return $this->successResponse([
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            'two_factor_confirmed_at' => $user->two_factor_confirmed_at?->toIso8601String(),
            'recovery_codes_remaining' => $user->hasTwoFactorEnabled() && is_array($user->two_factor_recovery_codes)
                ? count($user->two_factor_recovery_codes)
                : 0,
        ], 'Status 2FA berhasil diambil.');
    }

    /**
     * Hasilkan secret TOTP baru dan QR SVG lokal (belum mengaktifkan 2FA sampai dikonfirmasi).
     */
    public function setup(Request $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return $this->errorResponse(
                'Autentikasi dua faktor (2FA) sudah aktif. Nonaktifkan terlebih dahulu sebelum mengatur ulang.',
                409
            );
        }

        $secret = $this->twoFactorService->generateSecret();
        $otpAuthUrl = $this->twoFactorService->getOtpAuthUrl($user, $secret);
        $qrSvg = $this->twoFactorService->generateQrSvg($otpAuthUrl);
        $qrDataUri = $this->twoFactorService->generateQrDataUri($qrSvg);

        $user->two_factor_secret = $secret;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_last_used_slice = null;
        $user->save();

        return $this->successResponse([
            'secret' => $secret,
            'otpauth_url' => $otpAuthUrl,
            'qr_svg' => $qrSvg,
            'qr_data_uri' => $qrDataUri,
        ], 'Secret 2FA berhasil dibuat. Pindai QR Code lalu masukkan 6 digit kode OTP untuk konfirmasi.');
    }

    /**
     * Konfirmasi aktivasi 2FA dengan kode OTP valid pertama dari Google Authenticator.
     */
    public function confirm(ConfirmTwoFactorRequest $request): JsonResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return $this->errorResponse('Autentikasi dua faktor (2FA) sudah dikonfirmasi dan aktif.', 409);
        }

        if (empty($user->two_factor_secret)) {
            return $this->errorResponse(
                'Setup 2FA belum dimulai. Silakan generate QR Code terlebih dahulu.',
                422,
                ['code' => ['Setup 2FA belum dimulai.']]
            );
        }

        $verification = $this->twoFactorService->verifyTotpForUser($user, $request->input('code'));

        if ($verification['status'] !== 'valid') {
            $message = $verification['status'] === 'expired'
                ? 'Kode OTP sudah kedaluwarsa. Masukkan kode terbaru dari Authenticator.'
                : 'Kode OTP tidak valid. Pastikan waktu perangkat Anda sinkron.';

            return $this->errorResponse($message, 422, [
                'code' => [$message],
            ]);
        }

        $recoveryCodes = $this->twoFactorService->generateRecoveryCodes();

        $user->two_factor_confirmed_at = now();
        $user->two_factor_last_used_slice = $verification['slice'];
        $user->two_factor_recovery_codes = $recoveryCodes['hashed'];
        $user->save();

        return $this->successResponse([
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => $user->two_factor_confirmed_at->toIso8601String(),
            'recovery_codes' => $recoveryCodes['plain'],
        ], 'Autentikasi dua faktor (2FA) berhasil diaktifkan. Simpan kode cadangan Anda di tempat yang aman.');
    }

    /**
     * Nonaktifkan 2FA setelah verifikasi kata sandi saat ini dan kode OTP atau recovery code.
     */
    public function disable(DisableTwoFactorRequest $request): JsonResponse
    {
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return $this->errorResponse('Autentikasi dua faktor (2FA) belum diaktifkan pada akun ini.', 409);
        }

        if (! Hash::check($request->input('password'), $user->password)) {
            return $this->errorResponse('Kata sandi saat ini tidak valid.', 422, [
                'password' => ['Kata sandi saat ini tidak valid.'],
            ]);
        }

        $code = $this->twoFactorService->normalizeCode($request->input('code'));
        $isSixDigit = (bool) preg_match('/^\d{6}$/', $code);

        if ($isSixDigit) {
            $verification = $this->twoFactorService->verifyTotpForUser($user, $code);

            if ($verification['status'] !== 'valid') {
                $message = match ($verification['status']) {
                    'replay' => 'Kode OTP sudah pernah digunakan. Tunggu kode baru berikutnya.',
                    'expired' => 'Kode OTP sudah kedaluwarsa.',
                    default => 'Kode OTP tidak valid.',
                };

                return $this->errorResponse($message, 422, [
                    'code' => [$message],
                ]);
            }
        } elseif (! $this->twoFactorService->consumeRecoveryCode($user, $request->input('code'))) {
            return $this->errorResponse('Kode OTP atau recovery code tidak valid.', 422, [
                'code' => ['Kode OTP atau recovery code tidak valid.'],
            ]);
        }

        $user->two_factor_secret = null;
        $user->two_factor_recovery_codes = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_last_used_slice = null;
        $user->save();

        return $this->successResponse([
            'two_factor_enabled' => false,
        ], 'Autentikasi dua faktor (2FA) berhasil dinonaktifkan.');
    }

    /**
     * Verifikasi tahap kedua login menggunakan challenge_token dan kode OTP TOTP atau recovery code.
     */
    public function verify(VerifyTwoFactorRequest $request): JsonResponse
    {
        $accessToken = PersonalAccessToken::findToken($request->input('challenge_token'));

        if (! $accessToken || ! ($accessToken->tokenable instanceof User)) {
            $this->honeypotLogger->logTwoFactorEvent(
                request: $request,
                eventType: 'login_failed_2fa',
                severity: 'high',
                email: null,
                reason: 'Challenge token 2FA tidak valid atau tidak ditemukan',
            );

            return $this->errorResponse('Sesi verifikasi 2FA tidak valid atau sudah kedaluwarsa. Silakan login ulang.', 401);
        }

        $user = $accessToken->tokenable;
        $abilities = is_array($accessToken->abilities) ? $accessToken->abilities : [];

        if (! in_array('2fa:verify', $abilities, true) || in_array('*', $abilities, true)) {
            $this->honeypotLogger->logTwoFactorEvent(
                request: $request,
                eventType: 'login_failed_2fa',
                severity: 'high',
                email: $user->email,
                reason: 'Token tidak memiliki ability challenge 2fa:verify yang valid',
            );

            return $this->errorResponse('Token verifikasi 2FA tidak valid.', 401);
        }

        if ($accessToken->expires_at && $accessToken->expires_at->isPast()) {
            $accessToken->delete();

            $this->honeypotLogger->logTwoFactorEvent(
                request: $request,
                eventType: 'login_failed_2fa',
                severity: 'high',
                email: $user->email,
                reason: 'Challenge token 2FA sudah kedaluwarsa',
            );

            return $this->errorResponse('Sesi verifikasi 2FA telah kedaluwarsa. Silakan login ulang.', 401);
        }

        if (! $user->hasTwoFactorEnabled()) {
            $this->honeypotLogger->logTwoFactorEvent(
                request: $request,
                eventType: 'login_failed_2fa',
                severity: 'high',
                email: $user->email,
                reason: 'Pengguna tidak memiliki konfigurasi 2FA aktif untuk challenge token ini',
            );

            return $this->errorResponse('Konfigurasi 2FA tidak aktif pada akun ini.', 401);
        }

        $rawCode = $request->input('code');
        $normalized = $this->twoFactorService->normalizeCode($rawCode);
        $usedRecovery = false;

        if (preg_match('/^\d{6}$/', $normalized)) {
            $verification = $this->twoFactorService->verifyTotpForUser($user, $normalized);

            if ($verification['status'] === 'replay') {
                $this->honeypotLogger->logTwoFactorEvent(
                    request: $request,
                    eventType: 'login_failed_2fa',
                    severity: 'high',
                    email: $user->email,
                    reason: 'Terdeteksi replay attack: kode OTP sudah digunakan pada blok waktu 30 detik yang sama',
                );

                return $this->errorResponse(
                    'Kode OTP sudah pernah digunakan. Tunggu hingga kode baru muncul di aplikasi Authenticator.',
                    422,
                    ['code' => ['Kode OTP hanya dapat digunakan satu kali.']]
                );
            }

            if ($verification['status'] === 'expired') {
                $this->honeypotLogger->logTwoFactorEvent(
                    request: $request,
                    eventType: 'login_failed_2fa',
                    severity: 'warning',
                    email: $user->email,
                    reason: 'Kode OTP sudah kedaluwarsa',
                );

                return $this->errorResponse(
                    'Kode OTP sudah kedaluwarsa. Silakan masukkan kode terbaru.',
                    422,
                    ['code' => ['Kode OTP sudah kedaluwarsa.']]
                );
            }

            if ($verification['status'] !== 'valid') {
                $this->honeypotLogger->logTwoFactorEvent(
                    request: $request,
                    eventType: 'login_failed_2fa',
                    severity: 'warning',
                    email: $user->email,
                    reason: 'Kode OTP tidak valid',
                );

                return $this->errorResponse(
                    'Kode OTP tidak valid.',
                    422,
                    ['code' => ['Kode OTP tidak valid.']]
                );
            }

            $slice = (int) $verification['slice'];
            $updated = User::where('id', $user->id)
                ->where(function ($query) use ($slice) {
                    $query->whereNull('two_factor_last_used_slice')
                        ->orWhere('two_factor_last_used_slice', '<', $slice);
                })
                ->update(['two_factor_last_used_slice' => $slice]);

            if ($updated === 0) {
                $this->honeypotLogger->logTwoFactorEvent(
                    request: $request,
                    eventType: 'login_failed_2fa',
                    severity: 'high',
                    email: $user->email,
                    reason: 'Terdeteksi replay attack konkuren: kode OTP sudah digunakan',
                );

                return $this->errorResponse(
                    'Kode OTP sudah pernah digunakan. Tunggu kode baru berikutnya.',
                    422,
                    ['code' => ['Kode OTP hanya dapat digunakan satu kali.']]
                );
            }

            $user->refresh();
        } else {
            $usedRecovery = $this->twoFactorService->consumeRecoveryCode($user, $rawCode);

            if (! $usedRecovery) {
                $this->honeypotLogger->logTwoFactorEvent(
                    request: $request,
                    eventType: 'login_failed_2fa',
                    severity: 'warning',
                    email: $user->email,
                    reason: 'Recovery code 2FA tidak valid atau sudah terpakai',
                );

                return $this->errorResponse(
                    'Kode OTP atau recovery code tidak valid.',
                    422,
                    ['code' => ['Kode OTP atau recovery code tidak valid.']]
                );
            }

            $user->refresh();
        }

        $remember = str_contains($accessToken->name, ':remember');
        $accessToken->delete();

        $expiresAt = $remember ? now()->addDays(30) : now()->addDay();
        $tokenName = $user->adalahPeminjam() ? 'peminjam_token' : 'staff_token';
        $fullToken = $user->createToken($tokenName, ['*'], $expiresAt);

        $this->honeypotLogger->logTwoFactorEvent(
            request: $request,
            eventType: 'login_success_2fa',
            severity: 'info',
            email: $user->email,
            reason: $usedRecovery
                ? 'Verifikasi 2FA menggunakan recovery code berhasil'
                : 'Verifikasi 2FA TOTP berhasil',
        );

        return $this->successResponse([
            'token' => $fullToken->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => new UserResource($user),
        ], 'Verifikasi 2FA berhasil. Selamat datang di Invenio.');
    }
}
