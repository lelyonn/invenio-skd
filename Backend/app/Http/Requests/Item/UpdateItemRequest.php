<?php

namespace App\Http\Requests\Item;

use Illuminate\Foundation\Http\FormRequest;

class UpdateItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['sometimes', 'required', 'integer', 'exists:categories,id'],
            'total_stok' => ['sometimes', 'required', 'integer', 'min:0'],
            'stok_tersedia' => ['sometimes', 'required', 'integer', 'min:0'],
            'stok_perbaikan' => ['sometimes', 'required', 'integer', 'min:0'],
            'lokasi' => ['sometimes', 'required', 'string', 'max:255'],
            'kondisi' => ['sometimes', 'required', 'in:baik,rusak_ringan'],
            'foto' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $item = $this->route('item');
            $totalStok = $this->has('total_stok') ? (int) $this->total_stok : (int) $item->total_stok;
            $stokTersedia = $this->has('stok_tersedia') ? (int) $this->stok_tersedia : (int) $item->stok_tersedia;
            $stokPerbaikan = $this->has('stok_perbaikan') ? (int) $this->stok_perbaikan : (int) $item->stok_perbaikan;

            if (($stokTersedia + $stokPerbaikan) > $totalStok) {
                $validator->errors()->add('stok_tersedia', 'Jumlah stok tersedia dan perbaikan tidak boleh melebihi total stok.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama barang wajib diisi.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'total_stok.min' => 'Total stok minimal bernilai 0.',
            'stok_tersedia.min' => 'Stok tersedia minimal bernilai 0.',
            'stok_perbaikan.min' => 'Stok perbaikan minimal bernilai 0.',
            'kondisi.in' => 'Kondisi barang harus bernilai baik atau rusak_ringan.',
        ];
    }
}

