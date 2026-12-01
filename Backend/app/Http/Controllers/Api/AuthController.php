<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginPeminjamRequest;
use App\Http\Requests\Auth\LoginStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\LoginLockout;
use App\Models\User;
use App\Services\LoginSecurityService;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Hash dummy yang valid untuk mencegah timing attack saat akun pengguna tidak ditemukan
    private const DUMMY_HASH = '$2y$12$e8g3tJ/V1v9Y1a5v5Z7k6.N7lC6vWlC3RzN6XGq0xHnL8vT5wY5ea';

    public function __construct(
        private readonly LoginSecurityService $loginSecurity
    ) {}

    /**
     * Otentikasi khusus untuk staf (Administrator dan Petugas).
     */
    public function loginStaff(LoginStaffRequest $request): JsonResponse
    {
        $identifier = (string) $request->email;

        // 1. Cek apakah sedang terkena progressive delay atau lockout
        if ($blocked = $this->loginSecurity->checkBlocked($request, $identifier)) {
            return response()->json([
                'success' => false,
                'message' => $blocked['message'],
                'retry_after' => $blocked['retry_after'],
                'is_locked' => $blocked['is_locked'],
                'attempts' => $blocked['attempts'],
            ], 429);
        }

        $user = User::where('email', $identifier)->first();

        // 2. Pencegahan timing attack jika akun tidak ditemukan
        if (! $user) {
            Hash::check($request->password, self::DUMMY_HASH);
            $fail = $this->loginSecurity->recordFailure($request, $identifier, 'Staff account not found');

            return response()->json([
                'success' => false,
                'message' => $fail['message'],
                'retry_after' => $fail['retry_after'],
                'is_locked' => $fail['is_locked'],
                'attempts' => $fail['attempts'],
            ], $fail['status']);
        }

        // 3. Verifikasi kata sandi
        if (! Hash::check($request->password, $user->password)) {
            $fail = $this->loginSecurity->recordFailure($request, $identifier, 'Invalid staff password');

            return response()->json([
                'success' => false,
                'message' => $fail['message'],
                'retry_after' => $fail['retry_after'],
                'is_locked' => $fail['is_locked'],
                'attempts' => $fail['attempts'],
            ], $fail['status']);
        }

        // 4. Pastikan hanya role admin dan petugas yang diizinkan pada endpoint ini
        if (! $user->adalahAdmin() && ! $user->adalahPetugas()) {
            $fail = $this->loginSecurity->recordFailure($request, $identifier, 'Unauthorized role on staff login');

            return response()->json([
                'success' => false,
                'message' => $fail['message'],
                'retry_after' => $fail['retry_after'],
                'is_locked' => $fail['is_locked'],
                'attempts' => $fail['attempts'],
            ], $fail['status']);
        }

        $ingatSaya = (bool) $request->input('ingat_saya', false);

        // Jika 2FA aktif: reset counter lockout tanpa mencatat login_success sebelum OTP diverifikasi
        if ($user->hasTwoFactorEnabled()) {
            $this->resetLockoutCounter($request, $identifier);

            return $this->issueTwoFactorChallenge($user, $ingatSaya);
        }

        // 5. Login tanpa 2FA sukses -> reset counter lockout & catat log sukses
        $this->loginSecurity->recordSuccess($request, $identifier);

        // Tentukan masa kedaluwarsa token: 30 hari bila ingat_saya bernilai true, sebaliknya 1 hari
        $expiresAt = $ingatSaya ? now()->addDays(30) : now()->addDay();

        $tokenResult = $user->createToken('staff_token', ['*'], $expiresAt);

        return $this->successResponse([
            'token' => $tokenResult->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => new UserResource($user),
        ], 'Login staf berhasil.');
    }

    /**
     * Otentikasi khusus untuk mahasiswa/peminjam inventaris menggunakan NIM.
     */
    public function loginPeminjam(LoginPeminjamRequest $request): JsonResponse
    {
        $identifier = (string) $request->nim;

        // 1. Cek apakah sedang terkena progressive delay atau lockout
        if ($blocked = $this->loginSecurity->checkBlocked($request, $identifier)) {
            return response()->json([
                'success' => false,
                'message' => $blocked['message'],
                'retry_after' => $blocked['retry_after'],
                'is_locked' => $blocked['is_locked'],
                'attempts' => $blocked['attempts'],
            ], 429);
        }

        $user = User::where('nim', $identifier)->first();

        // 2. Pencegahan timing attack
        if (! $user) {
            Hash::check($request->password, self::DUMMY_HASH);
            $fail = $this->loginSecurity->recordFailure($request, $identifier, 'Peminjam NIM not found');

            return response()->json([
                'success' => false,
                'message' => $fail['message'],
                'retry_after' => $fail['retry_after'],
                'is_locked' => $fail['is_locked'],
                'attempts' => $fail['attempts'],
            ], $fail['status']);
        }

        // 3. Verifikasi kata sandi
        if (! Hash::check($request->password, $user->password)) {
            $fail = $this->loginSecurity->recordFailure($request, $identifier, 'Invalid peminjam password');

            return response()->json([
                'success' => false,
                'message' => $fail['message'],
                'retry_after' => $fail['retry_after'],
                'is_locked' => $fail['is_locked'],
                'attempts' => $fail['attempts'],
            ], $fail['status']);
        }

        // 4. Pastikan hanya role peminjam yang diizinkan pada endpoint ini
        if (! $user->adalahPeminjam()) {
            $fail = $this->loginSecurity->recordFailure($request, $identifier, 'Unauthorized role on peminjam login');

            return response()->json([
                'success' => false,
                'message' => $fail['message'],
                'retry_after' => $fail['retry_after'],
                'is_locked' => $fail['is_locked'],
                'attempts' => $fail['attempts'],
            ], $fail['status']);
        }

        $ingatSaya = (bool) $request->input('ingat_saya', false);

        // Jika 2FA aktif: reset counter lockout tanpa mencatat login_success sebelum OTP diverifikasi
        if ($user->hasTwoFactorEnabled()) {
            $this->resetLockoutCounter($request, $identifier);

            return $this->issueTwoFactorChallenge($user, $ingatSaya);
        }

        // 5. Login tanpa 2FA sukses -> reset counter lockout & catat log sukses
        $this->loginSecurity->recordSuccess($request, $identifier);

        // Masa berlaku token
        $expiresAt = $ingatSaya ? now()->addDays(30) : now()->addDay();

        $tokenResult = $user->createToken('peminjam_token', ['*'], $expiresAt);

        return $this->successResponse([
            'token' => $tokenResult->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $expiresAt->toIso8601String(),
            'user' => new UserResource($user),
        ], 'Login peminjam berhasil.');
    }

    /**
     * Reset counter gagal password saat kredensial tahap 1 benar untuk user 2FA (log sukses dicatat setelah OTP lolos).
     */
    private function resetLockoutCounter(Request $request, string $identifier): void
    {
        LoginLockout::where('identifier', strtolower(trim($identifier)))
            ->where('ip_address', $request->ip())
            ->update([
                'attempts' => 0,
                'available_at' => null,
                'locked_until' => null,
            ]);
    }

    /**
     * Terbitkan challenge token Sanctum terbatas (ability 2fa:verify, berlaku 5 menit).
     */
    private function issueTwoFactorChallenge(User $user, bool $ingatSaya): JsonResponse
    {
        $expiresAt = now()->addMinutes(TwoFactorService::CHALLENGE_TTL_MINUTES);
        $tokenName = $ingatSaya ? '2fa_challenge:remember' : '2fa_challenge';
        $challenge = $user->createToken($tokenName, ['2fa:verify'], $expiresAt);

        return $this->successResponse([
            'requires_2fa' => true,
            'challenge_token' => $challenge->plainTextToken,
            'expires_at' => $expiresAt->toIso8601String(),
        ], 'Verifikasi autentikasi dua faktor (2FA) diperlukan.');
    }

    /**
     * Cabut/hapus HANYA access token yang sedang digunakan saat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(null, 'Berhasil keluar dari sistem.');
    }

    /**
     * Dapatkan profil lengkap pengguna yang sedang aktif terautentikasi.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(new UserResource($request->user()), 'Profil pengguna berhasil diambil.');
    }
}
