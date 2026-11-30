<?php

namespace App\Http\Requests\Category;

use Illuminate\Foundation\Http\FormRequest;

class FilterCategoryRequest extends FormRequest
{
    /**
     * Otorisasi permintaan filter kategori.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi query parameter untuk daftar kategori.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

