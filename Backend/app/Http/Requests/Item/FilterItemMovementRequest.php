<?php

namespace App\Http\Requests\Item;

use App\Models\ItemMovement;
use Illuminate\Foundation\Http\FormRequest;

class FilterItemMovementRequest extends FormRequest
{
    /**
     * Otorisasi permintaan filter mutasi barang.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi query parameter untuk riwayat mutasi barang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipe' => ['nullable', 'string', 'in:' . implode(',', [
                ItemMovement::TIPE_PINJAM,
                ItemMovement::TIPE_KEMBALI,
                ItemMovement::TIPE_TAMBAH_STOK,
                ItemMovement::TIPE_PERBAIKAN,
            ])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

