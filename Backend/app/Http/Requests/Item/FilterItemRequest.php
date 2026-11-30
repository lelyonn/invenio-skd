<?php

namespace App\Http\Requests\Item;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class FilterItemRequest extends FormRequest
{
    /**
     * Otorisasi permintaan filter barang.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi query parameter untuk daftar barang inventaris.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'string', 'in:' . implode(',', [Item::STATUS_TERSEDIA, Item::STATUS_DIPINJAM, Item::STATUS_PERBAIKAN])],
            'kondisi' => ['nullable', 'string', 'in:' . implode(',', [Item::KONDISI_BAIK, Item::KONDISI_RUSAK_RINGAN])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

