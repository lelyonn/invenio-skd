<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificationResource extends JsonResource
{
    /**
     * Transformasikan data notifikasi ke bentuk array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'loan_id' => $this->loan_id,
            'tipe' => $this->tipe,
            'judul' => $this->judul,
            'pesan' => $this->pesan,
            'dibaca_pada' => $this->dibaca_pada?->toIso8601String(),
            'sudah_dibaca' => $this->dibaca_pada !== null,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}

