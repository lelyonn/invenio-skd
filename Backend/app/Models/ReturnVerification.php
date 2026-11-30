<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReturnVerification extends Model
{
    use HasFactory;

    // Konstanta hasil verifikasi barang
    public const HASIL_BAIK_LENGKAP = 'baik_lengkap';
    public const HASIL_RUSAK_HILANG = 'rusak_hilang';

    /**
     * Nama tabel terkait.
     *
     * @var string
     */
    protected $table = 'return_verifications';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'loan_id',
        'hasil_cek',
        'catatan',
        'petugas_id',
        'diverifikasi_pada',
    ];

    /**
     * Konfigurasi casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'diverifikasi_pada' => 'datetime',
        ];
    }

    /**
     * Relasi ke transaksi peminjaman.
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    /**
     * Relasi ke petugas yang melakukan verifikasi pengembalian.
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }
}

