<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Periksa apakah peran pengguna yang terautentikasi diizinkan mengakses endpoint.
     * Jika tidak sah, catat event ke honeypot.log (single-line NDJSON) dan balas HTTP 403 JSON.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Daftar role yang diizinkan (misal: 'admin' atau 'admin,petugas')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid atau belum terautentikasi.',
                'data' => null,
                'errors' => null,
            ], 401);
        }

        $allowedRoles = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $segment) {
                $trimmed = trim($segment);
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        if (in_array($user->role, $allowedRoles, true)) {
            return $next($request);
        }

        $this->writeRbacFailLog($request, $user, $allowedRoles);

        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengakses sumber daya ini.',
            'data' => null,
            'errors' => null,
        ], 403);
    }

    /**
     * Tulis 1 baris JSON valid (single-line NDJSON) ke storage/logs/honeypot.log
     * sesuai kontrak Mini SOC Grafana.
     *
     * @param  list<string>  $allowedRoles
     */
    private function writeRbacFailLog(Request $request, mixed $user, array $allowedRoles): void
    {
        $logPath = storage_path('logs/honeypot.log');
        File::ensureDirectoryExists(dirname($logPath));

        $payload = [
            'timestamp' => now()->toIso8601String(),
            'app' => 'invenio-skd',
            'source' => 'honeypot-tracker',
            'event_type' => 'auth_fail_rbac',
            'severity' => 'warning',
            'email' => $user->email ?? $user->nim,
            'ip' => $request->ip(),
            'method' => $request->method(),
            'endpoint' => '/'.ltrim($request->path(), '/'),
            'trap_field' => null,
            'reason' => "Unauthorized RBAC access attempt by role '{$user->role}' (required: ".implode(', ', $allowedRoles).')',
            'user_agent' => (string) $request->userAgent(),
        ];

        $line = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL;

        file_put_contents($logPath, $line, FILE_APPEND | LOCK_EX);
    }
}
