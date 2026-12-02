<?php

namespace App\Http\Requests\Loan;

use Illuminate\Foundation\Http\FormRequest;

class StoreGuestLoanRequest extends FormRequest
{
    /**
     * Otorisasi permintaan (publik / guest kru).
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi untuk pengajuan peminjaman tamu / kru TV.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nip' => ['required', 'string', 'max:50'],
            'nama' => ['required', 'string', 'max:255'],
            'divisi' => ['required', 'string', 'max:100'],
            'keperluan' => ['required', 'string', 'max:500'],
            'tanggal_pinjam' => ['required', 'date_format:Y-m-d'],
            'batas_kembali' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_pinjam'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'catatan' => ['nullable', 'string', 'max:500'],
            'captcha_token' => ['required', 'string', 'uuid'],
            'captcha_answer' => ['required', 'integer'],
        ];
    }

    /**
     * Kustomisasi atribut untuk pesan validasi berbahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'nip' => 'NIP / ID Karyawan',
            'nama' => 'Nama Kru / Peminjam',
            'divisi' => 'Divisi / Unit Kerja',
            'keperluan' => 'Keperluan Peminjaman',
            'tanggal_pinjam' => 'Tanggal Pinjam',
            'batas_kembali' => 'Batas Pengembalian',
            'items' => 'Daftar Barang',
            'items.*.item_id' => 'Barang',
            'items.*.jumlah' => 'Jumlah Unit',
            'catatan' => 'Catatan Tambahan',
            'captcha_token' => 'Token Verifikasi',
            'captcha_answer' => 'Jawaban Verifikasi',
        ];
    }
}
