<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LoanResource extends JsonResource
{
    /**
     * Transformasikan data transaksi peminjaman ke bentuk array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $peminjamData = null;
        if ($this->peminjam) {
            $peminjamData = new UserResource($this->peminjam);
        } elseif ($this->peminjam_nama || $this->peminjam_nip) {
            $peminjamData = [
                'id' => null,
                'nama' => $this->peminjam_nama,
                'nim' => $this->peminjam_nip,
                'divisi' => $this->peminjam_divisi,
                'role' => 'guest',
            ];
        }

        return [
            'id' => $this->id,
            'kode_transaksi' => $this->kode_transaksi,
            'peminjam_id' => $this->peminjam_id,
            'peminjam_nip' => $this->peminjam?->nim ?? $this->peminjam_nip,
            'peminjam_nama' => $this->peminjam?->nama ?? $this->peminjam_nama,
            'peminjam_divisi' => $this->peminjam_divisi,
            'keperluan' => $this->keperluan,
            'peminjam' => $peminjamData,
            'disetujui_oleh' => $this->disetujui_oleh,
            'disetujui_pada' => $this->disetujui_pada?->toIso8601String(),
            'disetujui_petugas' => $this->whenLoaded('disetujuiOleh', function () {
                return $this->disetujuiOleh ? new UserResource($this->disetujuiOleh) : null;
            }),
            'diserahkan_pada' => $this->diserahkan_pada?->toIso8601String(),
            'petugas_id' => $this->petugas_id,
            'petugas' => $this->whenLoaded('petugas', function () {
                return $this->petugas ? new UserResource($this->petugas) : null;
            }),
            'tanggal_pinjam' => $this->tanggal_pinjam?->format('Y-m-d'),
            'batas_kembali' => $this->batas_kembali?->format('Y-m-d'),
            'tanggal_kembali' => $this->tanggal_kembali?->format('Y-m-d'),
            'status' => $this->status,
            'catatan' => $this->catatan,
            'items' => $this->whenLoaded('items', function () {
                return $this->items->map(function ($item) {
                    return [
                        'item_id' => $item->id,
                        'kode' => $item->kode,
                        'nama' => $item->nama,
                        'lokasi' => $item->lokasi,
                        'kondisi' => $item->kondisi,
                        'jumlah' => (int) ($item->pivot->jumlah ?? 1),
                    ];
                });
            }),
            'verification' => $this->whenLoaded('verification', function () {
                return new ReturnVerificationResource($this->verification);
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

