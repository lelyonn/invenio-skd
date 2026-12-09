<?php

use App\Http\Middleware\CheckHoneypotTrap;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureFullAccessToken;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Percayai reverse proxy Render agar deteksi HTTPS, client IP, dan host terbaca benar
        $middleware->trustProxies(at: '*');

        // Daftarkan alias middleware role dan pembatasan token akses penuh (anti-bypass 2FA)
        $middleware->alias([
            'role' => CheckRole::class,
            'token.full' => EnsureFullAccessToken::class,
            'honeypot.trap' => CheckHoneypotTrap::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Catat seluruh error ke file log dengan konteks URL, method, dan ID pengguna
        $exceptions->report(function (Throwable $e) {
            $request = request();
            Log::error($e->getMessage(), [
                'url' => $request?->fullUrl(),
                'method' => $request?->method(),
                'user_id' => $request?->user()?->id,
                'exception' => get_class($e),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        });

        // Format respon validasi gagal dalam Bahasa Indonesia
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data yang dikirimkan tidak valid.',
                    'data' => null,
                    'errors' => $e->errors(),
                ], 422);
            }
        });

        // Format pesan otentikasi gagal dalam Bahasa Indonesia
        $exceptions->render(function (AuthenticationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi tidak valid atau belum terautentikasi.',
                    'data' => null,
                    'errors' => null,
                ], 401);
            }
        });

        // Format pesan akses ditolak (403)
        $exceptions->render(function (AuthorizationException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Akses ditolak. Anda tidak memiliki izin untuk melakukan tindakan ini.',
                    'data' => null,
                    'errors' => null,
                ], 403);
            }
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Akses ditolak. Anda tidak memiliki izin untuk mengakses sumber daya ini.',
                    'data' => null,
                    'errors' => null,
                ], 403);
            }
        });

        // Format pesan konflik (409)
        $exceptions->render(function (ConflictHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Terjadi konflik data atau status transaksi.',
                    'data' => null,
                    'errors' => null,
                ], 409);
            }
        });

        // Format pesan error PostgreSQL via QueryException (23503, 23505, 23514) tanpa mengekspos SQL ke pengguna
        $exceptions->render(function (QueryException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $sqlState = $e->errorInfo[0] ?? (string) $e->getCode();

                // 23503: Pelanggaran Foreign Key (RESTRICT / ON DELETE)
                if ($sqlState === '23503') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data tidak dapat dihapus karena masih dipakai oleh data lain.',
                        'data' => null,
                        'errors' => null,
                    ], 409);
                }

                // 23505: Pelanggaran Unique Constraint
                if ($sqlState === '23505') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data sudah terdaftar.',
                        'data' => null,
                        'errors' => null,
                    ], 422);
                }

                // 23514: Pelanggaran Check Constraint
                if ($sqlState === '23514') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data melanggar aturan integritas.',
                        'data' => null,
                        'errors' => null,
                    ], 422);
                }
            }
        });

        // Format pesan data atau endpoint tidak ditemukan (404)
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data atau rute tidak ditemukan.',
                    'data' => null,
                    'errors' => null,
                ], 404);
            }
        });

        // Format pesan method tidak diizinkan (405)
        $exceptions->render(function (MethodNotAllowedHttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Metode HTTP tidak diizinkan untuk endpoint ini.',
                    'data' => null,
                    'errors' => null,
                ], 405);
            }
        });

        // Format pesan pembatasan request / rate limiting (429) dengan retry_after
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                $retryAfter = (int) ($e->getHeaders()['Retry-After'] ?? 60);

                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak permintaan. Silakan tunggu beberapa saat lagi.',
                    'data' => null,
                    'errors' => null,
                    'retry_after' => $retryAfter,
                ], 429, $e->getHeaders());
            }
        });

        // Format pesan HTTP exception lainnya
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage() ?: 'Terjadi kesalahan pada permintaan HTTP.',
                    'data' => null,
                    'errors' => null,
                ], $e->getStatusCode());
            }
        });

        // Format pesan kesalahan server umum (500) dengan key debug kondisional
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson()) {
                // Biarkan HttpResponseException mengalirkan respons langsungnya (seperti pada throttle 429)
                if ($e instanceof HttpResponseException) {
                    return $e->getResponse();
                }

                // Biarkan exception yang sudah memiliki penanganan spesifik diproses oleh handlernya
                if ($e instanceof HttpException
                    || $e instanceof ValidationException
                    || $e instanceof AuthenticationException
                    || $e instanceof AuthorizationException
                    || $e instanceof AccessDeniedHttpException
                    || $e instanceof QueryException
                ) {
                    return null;
                }

                $payload = [
                    'success' => false,
                    'message' => 'Terjadi kesalahan pada server.',
                    'data' => null,
                    'errors' => null,
                ];

                if (config('app.debug')) {
                    $payload['debug'] = [
                        'message' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine(),
                    ];
                }

                return response()->json($payload, 500);
            }
        });
    })->create();
