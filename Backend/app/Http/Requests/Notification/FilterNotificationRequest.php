<?php

namespace App\Http\Requests\Notification;

use App\Models\Notifikasi;
use Illuminate\Foundation\Http\FormRequest;

class FilterNotificationRequest extends FormRequest
{
    /**
     * Otorisasi permintaan filter notifikasi.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi query parameter untuk daftar notifikasi.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'in:belum_dibaca,sudah_dibaca,semua'],
            'tipe' => ['nullable', 'string', 'in:' . implode(',', [
                Notifikasi::TIPE_JATUH_TEMPO,
                Notifikasi::TIPE_TERLAMBAT,
                Notifikasi::TIPE_PEMINJAMAN,
                Notifikasi::TIPE_PENGEMBALIAN,
            ])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

