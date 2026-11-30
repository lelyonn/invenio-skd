<?php

namespace App\Http\Requests\Export;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;

class FilterExportLoanRequest extends FormRequest
{
    /**
     * Otorisasi permintaan ekspor peminjaman.
     */
    public function authorize(): bool
    {
        return $this->user()?->adalahStaff() ?? false;
    }

    /**
     * Aturan validasi query parameter untuk ekspor data transaksi peminjaman.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'in:' . implode(',', ['semua', Loan::STATUS_DIPINJAM, Loan::STATUS_SELESAI, Loan::STATUS_TERLAMBAT])],
            'tanggal_pinjam_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_pinjam_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam_dari'],
        ];
    }
}

