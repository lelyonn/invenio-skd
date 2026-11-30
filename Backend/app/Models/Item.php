<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Item extends Model
{
    use HasFactory;

    // Konstanta kondisi barang
    public const KONDISI_BAIK = 'baik';
    public const KONDISI_RUSAK_RINGAN = 'rusak_ringan';

    // Konstanta status ketersediaan barang
    public const STATUS_TERSEDIA = 'tersedia';
    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_PERBAIKAN = 'perbaikan';

    /**
     * Atribut yang boleh diisi secara massal.
     * PERHATIAN: 'kode' dan 'status' sengaja TIDAK dimasukkan ke sini (dihasilkan otomatis oleh hook model).
     *
     * @var list<string>
     */
    protected $fillable = [
        'nama',
        'category_id',
        'total_stok',
        'stok_tersedia',
        'stok_perbaikan',
        'lokasi',
        'kondisi',
        'foto',
    ];

    /**
     * Atribut yang di-append otomatis saat serialisasi JSON.
     *
     * @var list<string>
     */
    protected $appends = [
        'stok_dipinjam',
    ];

    /**
     * Boot hook Eloquent untuk otomasi pembuatan kode dan sinkronisasi status barang.
     */
    protected static function booted(): void
    {
        // Hook creating: menghasilkan kode barang berformat INV-{KODE KATEGORI}-{4 digit urutan}
        // menggunakan SATU query atomik UPDATE ... RETURNING ke tabel categories.
        static::creating(function (Item $item) {
            if (empty($item->kode)) {
                $category = DB::selectOne(
                    "UPDATE categories SET urutan_terakhir = urutan_terakhir + 1 WHERE id = ? RETURNING kode, urutan_terakhir",
                    [$item->category_id]
                );

                if ($category) {
                    $item->kode = sprintf('INV-%s-%04d', $category->kode, $category->urutan_terakhir);
                }
            }
        });

        // Hook saving: selalu menghitung ulang status barang berdasarkan ketersediaan stok fisik
        static::saving(function (Item $item) {
            $tersedia = (int) ($item->stok_tersedia ?? 0);
            $total = (int) ($item->total_stok ?? 0);
            $perbaikan = (int) ($item->stok_perbaikan ?? 0);

            if ($tersedia > 0) {
                $item->status = self::STATUS_TERSEDIA;
            } elseif ($perbaikan > 0 && ($item->status === self::STATUS_PERBAIKAN || ($total - $perbaikan) === 0)) {
                $item->status = self::STATUS_PERBAIKAN;
            } elseif (($total - $perbaikan) > 0) {
                $item->status = self::STATUS_DIPINJAM;
            } else {
                $item->status = self::STATUS_PERBAIKAN;
            }
        });
    }

    /**
     * Accessor untuk menghitung jumlah stok yang sedang dipinjam:
     * total_stok - stok_tersedia - stok_perbaikan (minimal 0).
     */
    public function getStokDipinjamAttribute(): int
    {
        $total = (int) ($this->total_stok ?? 0);
        $tersedia = (int) ($this->stok_tersedia ?? 0);
        $perbaikan = (int) ($this->stok_perbaikan ?? 0);

        return max(0, $total - $tersedia - $perbaikan);
    }

    /**
     * Relasi ke kategori barang.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    /**
     * Relasi ke baris peminjaman (loan_items).
     */
    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'item_id');
    }

    /**
     * Relasi ke riwayat mutasi / log pergerakan stok barang.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(ItemMovement::class, 'item_id');
    }
}

