<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ItemResource extends JsonResource
{
    /**
     * Transformasikan data item inventaris ke bentuk array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kode' => $this->kode,
            'nama' => $this->nama,
            'category_id' => $this->category_id,
            'kategori_nama' => $this->category?->nama,
            'category' => $this->whenLoaded('category', function () {
                return new CategoryResource($this->category);
            }),
            'total_stok' => (int) $this->total_stok,
            'stok_tersedia' => (int) $this->stok_tersedia,
            'stok_perbaikan' => (int) $this->stok_perbaikan,
            'stok_dipinjam' => (int) $this->stok_dipinjam,
            'lokasi' => $this->lokasi,
            'kondisi' => $this->kondisi,
            'status' => $this->status,
            'foto' => $this->foto,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}

