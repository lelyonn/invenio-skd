<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

class Loan extends Model
{
    use HasFactory;

    // Konstanta status transaksi peminjaman
    public const STATUS_DIAJUKAN = 'diajukan';
    public const STATUS_DISETUJUI = 'disetujui';
    public const STATUS_DIPINJAM = 'dipinjam';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_TERLAMBAT = 'terlambat';
    public const STATUS_DITOLAK = 'ditolak';

    /**
     * Atribut yang dapat diisi secara massal.
     *
     * @var list<string>
     */
    protected $fillable = [
        'kode_transaksi',
        'peminjam_id',
        'peminjam_nip',
        'peminjam_nama',
        'peminjam_divisi',
        'keperluan',
        'disetujui_oleh',
        'disetujui_pada',
        'diserahkan_pada',
        'petugas_id',
        'tanggal_pinjam',
        'batas_kembali',
        'tanggal_kembali',
        'status',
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
            'tanggal_pinjam' => 'date',
            'batas_kembali' => 'date',
            'tanggal_kembali' => 'date',
            'disetujui_pada' => 'datetime',
            'diserahkan_pada' => 'datetime',
        ];
    }

    /**
     * Hasilkan kode transaksi berformat TRX-YYMMDD-NNN memanfaatkan sequence PostgreSQL loan_code_seq (atau fallback).
     *
     * @param \Carbon\Carbon|string|null $tanggal
     * @return string
     */
    public static function buatKode($tanggal = null): string
    {
        $date = $tanggal ? Carbon::parse($tanggal) : now();
        if (DB::getDriverName() === 'pgsql') {
            $seq = DB::selectOne("SELECT nextval('loan_code_seq') AS val");
            $val = $seq->val;
        } else {
            $val = (DB::table('loans')->max('id') ?? 0) + 1;
        }

        return sprintf('TRX-%s-%03d', $date->format('ymd'), $val);
    }

    /**
     * Relasi ke user peminjam (mahasiswa).
     */
    public function peminjam(): BelongsTo
    {
        return $this->belongsTo(User::class, 'peminjam_id');
    }

    /**
     * Relasi ke user petugas yang melayani peminjaman.
     */
    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id');
    }

    /**
     * Relasi ke baris pivot detail peminjaman (LoanItem).
     */
    public function loanItems(): HasMany
    {
        return $this->hasMany(LoanItem::class, 'loan_id');
    }

    /**
     * Relasi many-to-many ke barang yang dipinjam beserta jumlahnya di pivot.
     */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'loan_items', 'loan_id', 'item_id')
            ->withPivot('jumlah')
            ->withTimestamps();
    }

    /**
     * Relasi satu ke satu ke verifikasi pengembalian.
     */
    public function verification(): HasOne
    {
        return $this->hasOne(ReturnVerification::class, 'loan_id');
    }

    /**
     * Relasi ke riwayat mutasi stok terkait transaksi ini.
     */
    public function movements(): HasMany
    {
        return $this->hasMany(ItemMovement::class, 'loan_id');
    }

    /**
     * Relasi ke user admin yang menyetujui peminjaman.
     */
    public function disetujuiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'disetujui_oleh');
    }

    /**
     * Relasi ke notifikasi terkait peminjaman ini.
     */
    public function notifikasi(): HasMany
    {
        return $this->hasMany(Notifikasi::class, 'loan_id');
    }

    /**
     * Accessor untuk nama peminjam (baik akun user maupun guest).
     */
    public function getNamaPeminjamAttribute(): string
    {
        return $this->peminjam?->nama ?? $this->peminjam_nama ?? 'Tamu / Kru';
    }

    /**
     * Accessor untuk NIP/NIM peminjam.
     */
    public function getNipPeminjamAttribute(): ?string
    {
        return $this->peminjam?->nim ?? $this->peminjam_nip;
    }
}

