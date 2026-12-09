<?php

namespace App\Http\Middleware;

use App\Services\HoneypotLogService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckHoneypotTrap
{
    private const TRAP_FIELDS = [
        'company_website',
        'website_url',
        'hp_field',
    ];

    public function __construct(
        private readonly HoneypotLogService $honeypotLog,
    ) {}

    /**
     * Periksa apakah field jebakan (honeypot) terisi oleh bot/scanner.
     */
    public function handle(Request $request, Closure $next): Response
    {
        foreach (self::TRAP_FIELDS as $field) {
            $value = $request->input($field);
            if ($value !== null && trim((string) $value) !== '') {
                $identifier = $request->input('email') ?? $request->input('nim');

                $this->honeypotLog->logEvent(
                    request: $request,
                    eventType: 'honeypot_form',
                    severity: 'high',
                    email: is_string($identifier) && $identifier !== '' ? $identifier : null,
                    reason: "Honeypot form trap triggered via '{$field}'",
                    trapField: $field,
                );

                return response()->json([
                    'success' => false,
                    'message' => 'Permintaan ditolak oleh sistem keamanan.',
                    'data' => null,
                    'errors' => null,
                ], 422);
            }
        }

        return $next($request);
    }
}
