<?php

namespace App\Http\Requests\Report;

use Illuminate\Foundation\Http\FormRequest;

class FilterReportRequest extends FormRequest
{
    /**
     * Otorisasi permintaan filter laporan.
     */
    public function authorize(): bool
    {
        return $this->user()?->adalahStaff() ?? false;
    }

    /**
     * Aturan validasi query parameter untuk filter laporan periode.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ];
    }

    /**
     * Ambil tanggal awal dari start_date atau dari.
     */
    public function getStartDate(): ?string
    {
        return $this->query('start_date') ?: $this->query('dari');
    }

    /**
     * Ambil tanggal akhir dari end_date atau sampai.
     */
    public function getEndDate(): ?string
    {
        return $this->query('end_date') ?: $this->query('sampai');
    }
}

