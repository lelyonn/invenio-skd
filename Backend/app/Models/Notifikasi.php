<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    // Konstanta tipe notifikasi
    public const TIPE_JATUH_TEMPO = 'jatuh_tempo';
    public const TIPE_TERLAMBAT = 'terlambat';
    public const TIPE_PEMINJAMAN = 'peminjaman';
    public const TIPE_PENGEMBALIAN = 'pengembalian';

    /**
     * Nama tabel terkait.
     * Sesuai ketentuan, model Notifikasi menggunakan tabel 'notifications'.
     *
     * @var string
     */
    protected $table = 'notifications';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'loan_id',
        'tipe',
        'judul',
        'pesan',
        'dibaca_pada',
    ];

    /**
     * Konfigurasi casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'dibaca_pada' => 'datetime',
        ];
    }

    /**
     * Relasi ke penerima notifikasi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke transaksi peminjaman terkait notifikasi.
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }
}

