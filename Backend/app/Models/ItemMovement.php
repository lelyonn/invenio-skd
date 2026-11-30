<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemMovement extends Model
{
    use HasFactory;

    // Konstanta tipe pergerakan/mutasi stok
    public const TIPE_PINJAM = 'pinjam';
    public const TIPE_KEMBALI = 'kembali';
    public const TIPE_TAMBAH_STOK = 'tambah_stok';
    public const TIPE_PERBAIKAN = 'perbaikan';

    /**
     * Nama tabel terkait.
     *
     * @var string
     */
    protected $table = 'item_movements';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'item_id',
        'tipe',
        'jumlah',
        'loan_id',
        'user_id',
        'catatan',
    ];

    /**
     * Konfigurasi casting atribut model.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah' => 'integer',
        ];
    }

    /**
     * Relasi ke barang yang mengalami mutasi.
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    /**
     * Relasi ke transaksi peminjaman (bila mutasi berasal dari pinjam/kembali).
     */
    public function loan(): BelongsTo
    {
        return $this->belongsTo(Loan::class, 'loan_id');
    }

    /**
     * Relasi ke user / petugas yang mencatat atau menyebabkan mutasi.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

