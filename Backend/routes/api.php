<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CaptchaController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\DecoyController;
use App\Http\Controllers\Api\ExportController;
use App\Http\Controllers\Api\ItemController;
use App\Http\Controllers\Api\LoanController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TwoFactorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Invenio API (v1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // =========================================================================
    // 0. HEALTH CHECK PUBLIK
    // =========================================================================
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toIso8601String(),
        ]);
    });

    // =========================================================================
    // 1. ROUTE PUBLIK (AUTENTIKASI & AKSES KRU GUEST)
    // =========================================================================
    Route::prefix('auth')->group(function () {
        Route::post('/login/staff', [AuthController::class, 'loginStaff'])
            ->middleware('honeypot.trap');

        Route::post('/login/peminjam', [AuthController::class, 'loginPeminjam'])
            ->middleware('honeypot.trap');

        Route::post('/2fa/verify', [TwoFactorController::class, 'verify'])
            ->middleware('throttle:two-factor');
    });

    // Rute Publik Kru TV / Tamu (Katalog, Pengajuan Pinjam & Cetak Surat)
    Route::prefix('public')->group(function () {
        Route::get('/items', [ItemController::class, 'index']);
        Route::get('/items/{item}', [ItemController::class, 'show']);
        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/{category}', [CategoryController::class, 'show']);
        Route::get('/captcha', [CaptchaController::class, 'generate'])
            ->middleware('throttle:60,1');
        Route::post('/loans', [LoanController::class, 'storeGuest'])
            ->middleware('honeypot.trap');
        Route::get('/loans/{kode}/surat', [LoanController::class, 'cetakSurat']);
        Route::get('/loans/{kode}/surat-permohonan', [LoanController::class, 'cetakSuratPermohonan']);
        Route::get('/loans/{kode}/surat-approval', [LoanController::class, 'cetakSuratApproval']);
    });

    // Rute cetak surat langsung & alias v1
    Route::get('/loans/{kode}/surat', [LoanController::class, 'cetakSurat']);
    Route::get('/loans/{kode}/surat-permohonan', [LoanController::class, 'cetakSuratPermohonan']);
    Route::get('/loans/{kode}/surat-approval', [LoanController::class, 'cetakSuratApproval']);

    // Rute publik alternatif untuk kemudahan akses katalog barang
    Route::get('/items', [ItemController::class, 'index']);
    Route::get('/items/{item}', [ItemController::class, 'show']);
    Route::get('/categories', [CategoryController::class, 'index']);
    Route::get('/categories/{category}', [CategoryController::class, 'show']);

    // Rute umpan (Decoy) untuk menjebak scanner & attacker
    Route::any('/decoy', DecoyController::class)->middleware('throttle:60,1');
    foreach ([
        '/debug/env',
        '/admin/users',
        '/system/config',
        '/backup/export',
        '/phpinfo',
        '/graphql',
        '/swagger.json',
        '/actuator/env',
        '/uasSKD/',
    ] as $decoyApiPath) {
        Route::any($decoyApiPath, DecoyController::class);
    }

    // =========================================================================
    // 2. ROUTE TERPROTEKSI SANCTUM (auth:sanctum + token akses penuh)
    // =========================================================================
    Route::middleware(['auth:sanctum', 'token.full'])->group(function () {

        // --- Sesi & Profil Pengguna ---
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);

            // Manajemen Two-Factor Authentication (TOTP)
            Route::prefix('2fa')->group(function () {
                Route::get('/status', [TwoFactorController::class, 'status']);
                Route::post('/setup', [TwoFactorController::class, 'setup']);
                Route::post('/confirm', [TwoFactorController::class, 'confirm']);
                Route::post('/disable', [TwoFactorController::class, 'disable']);
            });
        });

        // Mutasi Barang
        Route::get('/items/{item}/movements', [ItemController::class, 'movements']);

        // Transaksi Peminjaman (Baca Log & Detail)
        Route::get('/loans', [LoanController::class, 'index']);
        Route::post('/loans', [LoanController::class, 'store']);
        Route::get('/loans/{loan}', [LoanController::class, 'show']);

        // Dashboard & Laporan
        Route::get('/dashboard/summary', [DashboardController::class, 'summary']);
        Route::get('/reports', [ReportController::class, 'index']);

        // Notifikasi Pengguna
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::patch('/notifications/{notifikasi}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);

        // Ekspor CSV
        Route::prefix('export')->group(function () {
            Route::get('/items', [ExportController::class, 'items']);
            Route::get('/loans', [ExportController::class, 'loans']);
            Route::get('/reports', [ExportController::class, 'reports']);
        });

        // ---------------------------------------------------------------------
        // GRUP OPERASIONAL GUDANG & ADMIN KANTOR (role:admin,petugas)
        // ---------------------------------------------------------------------
        Route::middleware('role:admin,petugas')->group(function () {
            // CRUD Kategori
            Route::post('/categories', [CategoryController::class, 'store']);
            Route::match(['put', 'patch'], '/categories/{category}', [CategoryController::class, 'update']);
            Route::delete('/categories/{category}', [CategoryController::class, 'destroy']);

            // Serah Terima Fisik Barang di Gudang (Potong Stok)
            Route::post('/loans/{loan}/serah-terima', [LoanController::class, 'serahTerima']);

            // Verifikasi Pengembalian Fisik Barang di Gudang (Kembalikan Stok)
            Route::post('/loans/{loan}/verifikasi', [LoanController::class, 'verify']);
        });

        // ---------------------------------------------------------------------
        // GRUP KHUSUS ADMINISTRATOR KANTOR (role:admin)
        // ---------------------------------------------------------------------
        Route::middleware('role:admin')->group(function () {
            // CRUD Mutasi Barang (Hanya Admin)
            Route::post('/items', [ItemController::class, 'store']);
            Route::match(['put', 'patch'], '/items/{item}', [ItemController::class, 'update']);
            Route::delete('/items/{item}', [ItemController::class, 'destroy']);

            // Otorisasi & Tolak Permohonan Surat Peminjaman
            Route::post('/loans/{loan}/setujui', [LoanController::class, 'setujui']);
            Route::post('/loans/{loan}/tolak', [LoanController::class, 'tolak']);
        });
    });
});
