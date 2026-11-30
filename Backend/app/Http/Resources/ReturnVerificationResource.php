<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReturnVerificationResource extends JsonResource
{
    /**
     * Transformasikan data verifikasi pengembalian ke bentuk array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'hasil_cek' => $this->hasil_cek,
            'catatan' => $this->catatan,
            'diverifikasi_pada' => $this->diverifikasi_pada?->toIso8601String(),
            'petugas' => $this->whenLoaded('petugas', function () {
                if (! $this->petugas) {
                    return null;
                }

                return [
                    'id' => $this->petugas->id,
                    'nama' => $this->petugas->nama,
                    'email' => $this->petugas->email,
                ];
            }),
        ];
    }
}

