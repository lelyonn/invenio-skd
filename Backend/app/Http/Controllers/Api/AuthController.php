<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginPeminjamRequest;
use App\Http\Requests\Auth\LoginStaffRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    // Hash dummy yang valid untuk mencegah timing attack saat akun pengguna tidak ditemukan
    private const DUMMY_HASH = '$2y$12$e8g3tJ/V1v9Y1a5v5Z7k6.N7lC6vWlC3RzN6XGq0xHnL8vT5wY5ea';

    /**
     * Otentikasi khusus untuk staf (Administrator dan Petugas).
     */
    public function loginStaff(LoginStaffRequest $request): JsonResponse
    {
        $user = User::where('email', $request->email)->first();

        // Pencegahan timing attack: eksekusi Hash::check terhadap hash dummy jika akun tidak ditemukan
        if (! $user) {
            Hash::check($request->password, self::DUMMY_HASH);

            return $this->errorResponse('Kredensial tidak valid.', 401);
        }

        // Verifikasi kata sandi
        if (! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('Kredensial tidak valid.', 401);
        }

        // Pastikan hanya role admin dan petugas yang diizinkan pada endpoint ini
        if (! $user->adalahAdmin() && ! $user->adalahPetugas()) {
            return $this->errorResponse('Kredensial tidak valid.', 401);
        }

        $ingatSaya = (bool) $request->input('ingat_saya', false);

        // Jika 2FA aktif, terbitkan challenge token terbatas (5 menit) sebelum token akses penuh
        if ($user->hasTwoFactorEnabled()) {
            return $this->issueTwoFactorChallenge($user, $ingatSaya);
        }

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
        $user = User::where('nim', $request->nim)->first();

        // Pencegahan timing attack
        if (! $user) {
            Hash::check($request->password, self::DUMMY_HASH);

            return $this->errorResponse('Kredensial tidak valid.', 401);
        }

        // Verifikasi kata sandi
        if (! Hash::check($request->password, $user->password)) {
            return $this->errorResponse('Kredensial tidak valid.', 401);
        }

        // Pastikan hanya role peminjam yang diizinkan pada endpoint ini
        if (! $user->adalahPeminjam()) {
            return $this->errorResponse('Kredensial tidak valid.', 401);
        }

        $ingatSaya = (bool) $request->input('ingat_saya', false);

        // Jika 2FA aktif, terbitkan challenge token terbatas (5 menit) sebelum token akses penuh
        if ($user->hasTwoFactorEnabled()) {
            return $this->issueTwoFactorChallenge($user, $ingatSaya);
        }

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
