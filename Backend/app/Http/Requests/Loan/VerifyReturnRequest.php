<?php

namespace App\Http\Requests\Loan;

use App\Models\ReturnVerification;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class VerifyReturnRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna memiliki hak akses untuk memverifikasi pengembalian.
     * Hanya admin dan petugas yang berwenang.
     */
    public function authorize(): bool
    {
        return $this->user()?->adalahStaff() ?? false;
    }

    /**
     * Aturan validasi payload verifikasi pengembalian barang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hasil_pemeriksaan' => ['nullable', 'string', 'in:baik_lengkap,rusak_hilang'],
            'hasil_cek' => ['nullable', 'string', 'in:baik_lengkap,rusak_hilang'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Pesan kesalahan validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'hasil_pemeriksaan.in' => 'Hasil pemeriksaan harus bernilai baik_lengkap atau rusak_hilang.',
            'hasil_cek.in' => 'Hasil cek harus bernilai baik_lengkap atau rusak_hilang.',
        ];
    }

    /**
     * Pastikan salah satu atribut hasil pemeriksaan disediakan.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $hasil = $this->input('hasil_pemeriksaan') ?: $this->input('hasil_cek');

            if (! $hasil) {
                $validator->errors()->add('hasil_pemeriksaan', 'Hasil pemeriksaan fisik wajib diisi (baik_lengkap atau rusak_hilang).');
            }
        });
    }

    /**
     * Ambil nilai hasil pemeriksaan yang valid.
     */
    public function getHasilPemeriksaan(): string
    {
        return $this->input('hasil_pemeriksaan') ?: $this->input('hasil_cek');
    }
}

