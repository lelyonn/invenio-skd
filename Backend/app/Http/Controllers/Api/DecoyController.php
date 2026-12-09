<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\HoneypotLogService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DecoyController extends Controller
{
    public function __construct(
        private readonly HoneypotLogService $honeypotLog,
    ) {}

    /**
     * Tangkap akses ke rute umpan (decoy), catat ke honeypot.log, lalu balas 404 standar.
     */
    public function __invoke(Request $request): Response
    {
        $identifier = $request->user()?->email
            ?? $request->input('email')
            ?? $request->input('nim');

        $targetPath = $request->input('target_path');
        $endpoint = is_string($targetPath) && str_starts_with($targetPath, '/')
            ? substr($targetPath, 0, 200)
            : null;

        $this->honeypotLog->logEvent(
            request: $request,
            eventType: 'decoy_route',
            severity: 'high',
            email: is_string($identifier) && $identifier !== '' ? $identifier : null,
            reason: 'Decoy trap route accessed',
            endpoint: $endpoint,
        );

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => 'Data atau rute tidak ditemukan.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        return response('Not Found', 404);
    }
}
