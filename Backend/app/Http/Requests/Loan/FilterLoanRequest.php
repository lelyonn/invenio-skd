<?php

namespace App\Http\Requests\Loan;

use App\Models\Loan;
use Illuminate\Foundation\Http\FormRequest;

class FilterLoanRequest extends FormRequest
{
    /**
     * Otorisasi permintaan filter peminjaman.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi query parameter untuk daftar transaksi peminjaman.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'in:' . implode(',', [
                'semua',
                Loan::STATUS_DIAJUKAN,
                Loan::STATUS_DISETUJUI,
                Loan::STATUS_DIPINJAM,
                Loan::STATUS_SELESAI,
                Loan::STATUS_TERLAMBAT,
                Loan::STATUS_DITOLAK,
            ])],
            'search' => ['nullable', 'string', 'max:255'],
            'tanggal_pinjam' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_pinjam_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_pinjam_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam_dari'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

