<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    /**
     * Transformasikan data resource pengguna menjadi array JSON.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'email' => $this->email,
            'nim' => $this->nim,
            'role' => $this->role,
            'two_factor_enabled' => $this->hasTwoFactorEnabled(),
        ];
    }
}

