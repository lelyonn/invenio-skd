<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Konfigurasi rate limiter untuk percobaan login: 5 kali per menit per kombinasi identitas (email/nim) dan IP
        RateLimiter::for('login', function (Request $request) {
            $identifier = (string) ($request->input('email') ?? $request->input('nim') ?? '');
            $key = Str::lower(trim($identifier)) . '|' . $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan masuk. Silakan coba lagi nanti.',
                    'data' => null,
                    'errors' => [
                        'retry_after' => $retryAfter,
                    ],
                    'retry_after' => $retryAfter,
                ], 429, $headers);
            });
        });

        // Rate limiter khusus verifikasi OTP 2FA: 5 percobaan per menit per IP dan challenge token
        RateLimiter::for('two-factor', function (Request $request) {
            $challenge = (string) ($request->input('challenge_token') ?? $request->bearerToken() ?? '');
            $tokenHash = $challenge !== '' ? hash('sha256', $challenge) : 'anonymous';
            $key = $tokenHash . '|' . $request->ip();

            return Limit::perMinute(5)->by($key)->response(function (Request $request, array $headers) {
                $retryAfter = (int) ($headers['Retry-After'] ?? 60);

                return response()->json([
                    'success' => false,
                    'message' => 'Terlalu banyak percobaan verifikasi 2FA. Silakan coba lagi nanti.',
                    'data' => null,
                    'errors' => [
                        'retry_after' => $retryAfter,
                    ],
                    'retry_after' => $retryAfter,
                ], 429, $headers);
            });
        });
    }
}
