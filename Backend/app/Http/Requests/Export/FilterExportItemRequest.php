<?php

namespace App\Http\Requests\Export;

use App\Models\Item;
use Illuminate\Foundation\Http\FormRequest;

class FilterExportItemRequest extends FormRequest
{
    /**
     * Otorisasi permintaan ekspor barang.
     */
    public function authorize(): bool
    {
        return $this->user()?->adalahStaff() ?? false;
    }

    /**
     * Aturan validasi query parameter untuk ekspor katalog barang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'status' => ['nullable', 'string', 'in:' . implode(',', [Item::STATUS_TERSEDIA, Item::STATUS_DIPINJAM, Item::STATUS_PERBAIKAN])],
            'kondisi' => ['nullable', 'string', 'in:' . implode(',', [Item::KONDISI_BAIK, Item::KONDISI_RUSAK_RINGAN])],
        ];
    }
}

