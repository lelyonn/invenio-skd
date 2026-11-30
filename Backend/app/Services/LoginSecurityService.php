<?php

namespace App\Services;

use App\Models\LoginLockout;
use Illuminate\Http\Request;

class LoginSecurityService
{
    private const MAX_ATTEMPTS = 5;
    private const LOCKOUT_SECONDS = 900; // 15 menit

    /**
     * Cek apakah identifier + IP sedang terkena progressive delay atau lockout.
     * Mengembalikan array detail blokir jika masih terkunci, atau null jika boleh lanjut.
     */
    public function checkBlocked(Request $request, string $identifier): ?array
    {
        $record = $this->getRecord($identifier, $request->ip());

        if (! $record || ! $record->available_at) {
            return null;
        }

        if (now()->lt($record->available_at)) {
            $retryAfter = (int) ceil(now()->diffInSeconds($record->available_at, false));
            $isLocked = $record->locked_until && now()->lt($record->locked_until);

            $reason = $isLocked
                ? "Account locked due to {$record->attempts} failed attempts. Retry in {$retryAfter}s."
                : "Progressive delay active ({$record->attempts} failed attempts). Retry in {$retryAfter}s.";

            $this->writeSocLog(
                request: $request,
                eventType: $isLocked ? 'login_failed_locked' : 'login_failed_delayed',
                severity: $isLocked ? 'high' : 'warning',
                identifier: $identifier,
                reason: $reason
            );

            return [
                'is_locked' => $isLocked,
                'retry_after' => max(1, $retryAfter),
                'attempts' => $record->attempts,
                'message' => $isLocked
                    ? "Akun dikunci sementara karena terlalu banyak percobaan gagal. Coba lagi dalam {$this->formatDuration($retryAfter)}."
                    : "Terlalu banyak percobaan gagal. Silakan tunggu {$retryAfter} detik sebelum mencoba lagi.",
            ];
        }

        // Jika masa lockout penuh sudah lewat, reset counter agar mulai dari awal
        if ($record->locked_until && now()->gte($record->locked_until)) {
            $record->update([
                'attempts' => 0,
                'available_at' => null,
                'locked_until' => null,
            ]);
        }

        return null;
    }

    /**
     * Catat kegagalan login, hitung progressive delay / lockout, dan tulis ke honeypot.log.
     */
    public function recordFailure(Request $request, string $identifier, string $baseReason = 'Invalid credentials'): array
    {
        $record = LoginLockout::firstOrCreate(
            [
                'identifier' => strtolower(trim($identifier)),
                'ip_address' => $request->ip(),
            ],
            [
                'attempts' => 0,
            ]
        );

        $attempts = $record->attempts + 1;
        $delaySeconds = $this->calculateDelaySeconds($attempts);
        $isLocked = $attempts >= self::MAX_ATTEMPTS;

        $availableAt = $delaySeconds > 0 ? now()->addSeconds($delaySeconds) : null;
        $lockedUntil = $isLocked ? now()->addSeconds(self::LOCKOUT_SECONDS) : null;

        $record->update([
            'attempts' => $attempts,
            'available_at' => $availableAt,
            'locked_until' => $lockedUntil,
        ]);

        if ($isLocked) {
            $eventType = 'login_failed_locked';
            $severity = 'high';
            $reason = "{$baseReason} - Account locked for " . self::LOCKOUT_SECONDS . "s (attempt #{$attempts})";
            $message = "Akun dikunci sementara selama 15 menit setelah {$attempts} kali percobaan gagal.";
            $status = 429;
        } elseif ($delaySeconds > 0) {
            $eventType = 'login_failed_delayed';
            $severity = 'warning';
            $reason = "{$baseReason} - Progressive delay {$delaySeconds}s applied (attempt #{$attempts})";
            $message = "Kredensial tidak valid. Silakan tunggu {$delaySeconds} detik sebelum mencoba kembali.";
            $status = 429;
        } else {
            $eventType = 'login_failed';
            $severity = 'info';
            $reason = "{$baseReason} (attempt #{$attempts}/" . self::MAX_ATTEMPTS . ")";
            $remaining = self::MAX_ATTEMPTS - $attempts;
            $message = "Kredensial tidak valid. Sisa percobaan sebelum penundaan/penguncian: {$remaining} kali.";
            $status = 401;
        }

        $this->writeSocLog(
            request: $request,
            eventType: $eventType,
            severity: $severity,
            identifier: $identifier,
            reason: $reason
        );

        return [
            'status' => $status,
            'message' => $message,
            'retry_after' => $delaySeconds,
            'is_locked' => $isLocked,
            'attempts' => $attempts,
        ];
    }

    /**
     * Reset hitungan saat login berhasil dan tulis log login_success.
     */
    public function recordSuccess(Request $request, string $identifier): void
    {
        $record = $this->getRecord($identifier, $request->ip());

        if ($record) {
            $record->update([
                'attempts' => 0,
                'available_at' => null,
                'locked_until' => null,
            ]);
        }

        $this->writeSocLog(
            request: $request,
            eventType: 'login_success',
            severity: 'info',
            identifier: $identifier,
            reason: 'Authentication successful'
        );
    }

    /**
     * Aturan progressive delay:
     * Attempt 1-2: 0 detik
     * Attempt 3  : 5 detik
     * Attempt 4  : 15 detik
     * Attempt >=5: 900 detik (15 menit lockout)
     */
    private function calculateDelaySeconds(int $attempts): int
    {
        if ($attempts >= self::MAX_ATTEMPTS) {
            return self::LOCKOUT_SECONDS;
        }

        return match ($attempts) {
            3 => 5,
            4 => 15,
            default => 0,
        };
    }

    private function getRecord(string $identifier, string $ip): ?LoginLockout
    {
        return LoginLockout::where('identifier', strtolower(trim($identifier)))
            ->where('ip_address', $ip)
            ->first();
    }

    private function formatDuration(int $seconds): string
    {
        if ($seconds < 60) {
            return "{$seconds} detik";
        }

        $minutes = (int) ceil($seconds / 60);
        return "{$minutes} menit";
    }

    /**
     * Tulis 1 baris NDJSON valid ke Backend/storage/logs/honeypot.log sesuai kontrak tim.
     */
    private function writeSocLog(
        Request $request,
        string $eventType,
        string $severity,
        string $identifier,
        string $reason
    ): void {
        $payload = [
            'timestamp' => now()->toIso8601String(),
            'app' => 'invenio-skd',
            'source' => 'honeypot-tracker',
            'event_type' => $eventType,
            'severity' => $severity,
            'email' => $identifier,
            'ip' => $request->ip(),
            'method' => $request->method(),
            'endpoint' => '/' . ltrim($request->path(), '/'),
            'trap_field' => null,
            'reason' => $reason,
            'user_agent' => (string) $request->userAgent(),
        ];

        $logPath = storage_path('logs/honeypot.log');
        $line = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;

        file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX);
    }
}