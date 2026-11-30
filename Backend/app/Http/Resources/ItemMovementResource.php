<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemMovementResource extends JsonResource
{
    /**
     * Transformasikan riwayat mutasi barang ke bentuk array JSON.
     * Menyediakan seluruh field mutasi: pelaku, peminjam (nama dan NIM), tanggal pinjam dan kembali,
     * durasi, kondisi saat kembali, terurut terbaru; aman untuk mutasi tanpa transaksi.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isModel = $this->resource instanceof Model;

        // Tanggal dan durasi peminjaman dalam hari
        $durasiHari = null;
        $tglPinjam = $this->tanggal_pinjam ?? ($isModel ? $this->resource->loan?->tanggal_pinjam?->format('Y-m-d') : null);
        $tglKembali = $this->tanggal_kembali ?? ($isModel ? $this->resource->loan?->tanggal_kembali?->format('Y-m-d') : null);

        if ($tglPinjam && $tglKembali) {
            $p = Carbon::parse($tglPinjam);
            $k = Carbon::parse($tglKembali);
            $durasiHari = (int) $p->diffInDays($k);
        }

        // 1. Pelaku pencatat mutasi (staf inventaris atau user pencatat)
        $pelaku = null;
        if (! empty($this->user_id)) {
            $pelaku = [
                'id' => (int) $this->user_id,
                'nama' => $this->user_nama ?? ($isModel ? $this->resource->user?->nama : null),
                'nim' => $this->user_nim ?? ($isModel ? $this->resource->user?->nim : null),
            ];
        } elseif ($isModel && $this->resource->user) {
            $pelaku = [
                'id' => (int) $this->resource->user->id,
                'nama' => $this->resource->user->nama,
                'nim' => $this->resource->user->nim,
            ];
        }

        // 2. Mahasiswa / pengguna peminjam terkait transaksi
        $peminjam = null;
        if (! empty($this->peminjam_id)) {
            $peminjam = [
                'id' => (int) $this->peminjam_id,
                'nama' => $this->peminjam_nama,
                'nim' => $this->peminjam_nim,
            ];
        } elseif ($isModel && $this->resource->loan?->peminjam) {
            $peminjam = [
                'id' => (int) $this->resource->loan->peminjam->id,
                'nama' => $this->resource->loan->peminjam->nama,
                'nim' => $this->resource->loan->peminjam->nim,
            ];
        }

        // Pengguna (fallback kompatibilitas: pelaku bila ada, atau peminjam)
        $pengguna = $pelaku ?: $peminjam;

        // 3. Objek transaksi detail jika mutasi terkait peminjaman/pengembalian
        $transaksi = null;
        $loanId = $this->loan_id ?? ($isModel ? $this->resource->loan?->id : null);
        $kondisiKembali = $this->kondisi_saat_kembali ?? ($isModel ? $this->resource->loan?->verification?->hasil_cek : null);

        if ($loanId) {
            $kodeTransaksi = $this->kode_transaksi ?? ($isModel ? $this->resource->loan?->kode_transaksi : null);

            $transaksi = [
                'id' => (int) $loanId,
                'kode_transaksi' => $kodeTransaksi,
                'peminjam' => $peminjam,
                'tanggal_pinjam' => $tglPinjam ? Carbon::parse($tglPinjam)->format('Y-m-d') : null,
                'tanggal_kembali' => $tglKembali ? Carbon::parse($tglKembali)->format('Y-m-d') : null,
                'durasi' => $durasiHari,
                'durasi_hari' => $durasiHari,
                'kondisi_saat_kembali' => $kondisiKembali,
            ];
        }

        $createdAt = $this->created_at ? Carbon::parse($this->created_at)->toIso8601String() : null;

        return [
            'id' => (int) $this->id,
            'item_id' => (int) $this->item_id,
            'tipe' => $this->tipe,
            'jumlah' => (int) $this->jumlah,
            'catatan' => $this->catatan,
            'pelaku' => $pelaku,
            'peminjam' => $peminjam,
            'tanggal_pinjam' => $tglPinjam ? Carbon::parse($tglPinjam)->format('Y-m-d') : null,
            'tanggal_kembali' => $tglKembali ? Carbon::parse($tglKembali)->format('Y-m-d') : null,
            'durasi' => $durasiHari,
            'durasi_hari' => $durasiHari,
            'kondisi_saat_kembali' => $kondisiKembali,
            'pengguna' => $pengguna,
            'transaksi' => $transaksi,
            'waktu_mutasi' => $createdAt,
        ];
    }
}
