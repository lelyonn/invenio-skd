<?php

namespace App\Services;

use Illuminate\Http\Request;

class HoneypotLogService
{
    /**
     * Lokasi file log keamanan Mini SOC yang dibaca oleh Promtail -> Loki -> Grafana.
     */
    public function logPath(): string
    {
        return storage_path('logs/honeypot.log');
    }

    /**
     * Catat event autentikasi / keamanan 2FA ke honeypot.log dalam format 1 baris JSON valid (NDJSON).
     */
    public function logTwoFactorEvent(
        Request $request,
        string $eventType,
        string $severity,
        ?string $email,
        string $reason,
    ): void {
        $entry = [
            'timestamp' => now()->toIso8601String(),
            'app' => 'invenio-skd',
            'source' => 'honeypot-tracker',
            'event_type' => $eventType,
            'severity' => $severity,
            'email' => $email,
            'ip' => $request->ip(),
            'method' => $request->method(),
            'endpoint' => '/' . ltrim($request->path(), '/'),
            'trap_field' => null,
            'reason' => $reason,
            'user_agent' => $request->userAgent(),
        ];

        $this->writeLine($entry);
    }

    /**
     * Tulis satu objek log sebagai satu baris JSON (NDJSON) tanpa pretty-print.
     *
     * @param  array<string, mixed>  $entry
     */
    private function writeLine(array $entry): void
    {
        $path = $this->logPath();
        $directory = dirname($path);

        if (! is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }

        $json = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false) {
            return;
        }

        @file_put_contents($path, $json . PHP_EOL, FILE_APPEND | LOCK_EX);
    }
}
