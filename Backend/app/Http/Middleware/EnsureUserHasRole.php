<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    /**
     * Tangani permintaan dan periksa kecocokan hak akses (role).
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @param  string  ...$roles  Daftar role yang diizinkan (misal: 'admin', 'petugas')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Pastikan pengguna terautentikasi
        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi tidak valid atau belum terautentikasi.',
                'data' => null,
                'errors' => null,
            ], 401);
        }

        // Administrator SELALU lolos di semua pengecekan peran (mengelola seluruh sistem)
        if ($user->adalahAdmin()) {
            return $next($request);
        }

        // Kumpulkan semua role yang diizinkan (mendukung pemanggilan variadic maupun string koma)
        $allowedRoles = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $r) {
                $trimmed = trim($r);
                if ($trimmed !== '') {
                    $allowedRoles[] = $trimmed;
                }
            }
        }

        // Periksa apakah peran pengguna termasuk dalam daftar yang diizinkan
        if (in_array($user->role, $allowedRoles, true)) {
            return $next($request);
        }

        // Tolak akses jika peran tidak sesuai
        return response()->json([
            'success' => false,
            'message' => 'Akses ditolak. Anda tidak memiliki izin untuk mengakses sumber daya ini.',
            'data' => null,
            'errors' => null,
        ], 403);
    }
}
