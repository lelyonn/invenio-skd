<?php

namespace App\Http\Middleware;

use App\Services\HoneypotLogService;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureFullAccessToken
{
    public function __construct(
        private readonly HoneypotLogService $honeypotLogger,
    ) {}

    /**
     * Pastikan token Sanctum memiliki akses penuh ('*') dan bukan challenge_token 2FA sementara.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $bearer = $request->bearerToken();

        // Jika Bearer token dikirim di header, validasi langsung token tersebut agar akurat meski guard ter-cache di test
        if (is_string($bearer) && $bearer !== '') {
            $accessToken = PersonalAccessToken::findToken($bearer);

            if (! $accessToken || ($accessToken->expires_at && $accessToken->expires_at->isPast())) {
                return response()->json([
                    'success' => false,
                    'message' => 'Sesi tidak valid atau belum terautentikasi.',
                    'data' => null,
                    'errors' => null,
                ], 401);
            }

            if (! $accessToken->can('*')) {
                $tokenOwner = $accessToken->tokenable;
                $this->honeypotLogger->logTwoFactorEvent(
                    request: $request,
                    eventType: 'login_failed_2fa_bypass',
                    severity: 'high',
                    email: $tokenOwner?->email ?? $user?->email,
                    reason: 'Percobaan bypass challenge token 2FA pada endpoint terproteksi',
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Token tantangan 2FA tidak dapat digunakan untuk mengakses endpoint ini. Selesaikan verifikasi OTP terlebih dahulu.',
                    'data' => null,
                    'errors' => null,
                ], 403);
            }

            return $next($request);
        }

        $token = $user?->currentAccessToken();

        if ($user && $token && ! $user->tokenCan('*')) {
            $this->honeypotLogger->logTwoFactorEvent(
                request: $request,
                eventType: 'login_failed_2fa_bypass',
                severity: 'high',
                email: $user->email,
                reason: 'Percobaan bypass challenge token 2FA pada endpoint terproteksi',
            );

            return response()->json([
                'success' => false,
                'message' => 'Token tantangan 2FA tidak dapat digunakan untuk mengakses endpoint ini. Selesaikan verifikasi OTP terlebih dahulu.',
                'data' => null,
                'errors' => null,
            ], 403);
        }

        return $next($request);
    }
}
