<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    // Menggunakan HasApiTokens untuk Sanctum dan HasFactory, sengaja tanpa Notifiable agar tidak bentrok dengan tabel notifications kustom
    use HasApiTokens, HasFactory;

    // Konstanta daftar peran pengguna
    public const ROLE_ADMIN = 'admin';
    public const ROLE_PETUGAS = 'petugas';
    public const ROLE_STAFF = 'staff';
    public const ROLE_PEMINJAM = 'peminjam';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'email',
        'nim',
        'password',
        'role',
    ];

    /**
     * Atribut yang disembunyikan saat serialisasi.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'two_factor_confirmed_at',
        'two_factor_last_used_slice',
    ];

    /**
     * Konfigurasi casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'array',
            'two_factor_confirmed_at' => 'datetime',
            'two_factor_last_used_slice' => 'integer',
        ];
    }

    /**
     * Periksa apakah autentikasi dua faktor (TOTP) sudah dikonfirmasi aktif.
     */
    public function hasTwoFactorEnabled(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Periksa apakah pengguna adalah Administrator.
     */
    public function adalahAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Periksa apakah pengguna adalah Petugas.
     */
    public function adalahPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    /**
     * Periksa apakah pengguna adalah Staf (Admin, Petugas, atau Staff).
     */
    public function adalahStaff(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_PETUGAS, self::ROLE_STAFF], true);
    }

    /**
     * Periksa apakah pengguna adalah Peminjam (Mahasiswa/Staff).
     */
    public function adalahPeminjam(): bool
    {
        return $this->role === self::ROLE_PEMINJAM;
    }

    /**
     * Relasi ke transaksi peminjaman di mana user adalah peminjam.
     */
    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class, 'peminjam_id');
    }

    /**
     * Relasi ke transaksi peminjaman yang diproses oleh petugas.
     */
    public function loansDiproses(): HasMany
    {
        return $this->hasMany(Loan::class, 'petugas_id');
    }

    /**
     * Relasi ke verifikasi pengembalian yang dilakukan oleh petugas.
     */
    public function verifikasi(): HasMany
    {
        return $this->hasMany(ReturnVerification::class, 'petugas_id');
    }

    /**
     * Relasi ke notifikasi yang diterima pengguna.
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'user_id');
    }
}
