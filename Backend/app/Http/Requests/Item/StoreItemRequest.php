<?php

namespace App\Http\Requests\Item;

use Illuminate\Foundation\Http\FormRequest;

class StoreItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'total_stok' => ['required', 'integer', 'min:1'],
            'lokasi' => ['required', 'string', 'max:255'],
            'kondisi' => ['required', 'in:baik,rusak_ringan'],
            'foto' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama barang wajib diisi.',
            'category_id.required' => 'Kategori wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'total_stok.required' => 'Total stok awal wajib diisi.',
            'total_stok.min' => 'Total stok minimal bernilai 1.',
            'lokasi.required' => 'Lokasi penempatan barang wajib diisi.',
            'kondisi.required' => 'Kondisi barang wajib ditentukan.',
            'kondisi.in' => 'Kondisi barang harus bernilai baik atau rusak_ringan.',
        ];
    }
}

