<?php

namespace App\Http\Requests\Loan;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreLoanRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna memiliki hak akses untuk mengirim permintaan ini.
     */
    public function authorize(): bool
    {
        // Otorisasi role spesifik diperiksa pada withValidator
        return true;
    }

    /**
     * Aturan validasi payload permohonan peminjaman barang.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'peminjam_id' => ['nullable', 'integer', 'exists:users,id'],
            'nim' => ['nullable', 'string', 'exists:users,nim'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_id' => ['required', 'integer', 'exists:items,id'],
            'items.*.jumlah' => ['required', 'integer', 'min:1'],
            'tanggal_pinjam' => ['nullable', 'date_format:Y-m-d'],
            'batas_kembali' => ['nullable', 'date_format:Y-m-d'],
            'batas_pengembalian' => ['nullable', 'date_format:Y-m-d'],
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
            'items.required' => 'Daftar barang pinjaman wajib disertakan.',
            'items.min' => 'Minimal satu barang harus dipinjam.',
            'items.*.item_id.required' => 'ID barang wajib diisi.',
            'items.*.item_id.exists' => 'Barang yang dipilih tidak ditemukan di inventaris.',
            'items.*.jumlah.required' => 'Jumlah barang wajib diisi.',
            'items.*.jumlah.min' => 'Jumlah barang minimal 1 unit.',
            'tanggal_pinjam.date_format' => 'Format tanggal pinjam harus YYYY-MM-DD.',
            'batas_kembali.date_format' => 'Format batas pengembalian harus YYYY-MM-DD.',
            'batas_pengembalian.date_format' => 'Format batas pengembalian harus YYYY-MM-DD.',
        ];
    }

    /**
     * Validasi kustom tambahan untuk pengecekan hak peminjam, tanggal, dan relasi peran.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $peminjamId = $this->input('peminjam_id');
            $nim = $this->input('nim');

            // 1. Pastikan identitas peminjam disediakan
            if (! $peminjamId && ! $nim) {
                // Jika user login adalah peminjam dan tidak mengirim peminjam_id/nim, defaultkan ke dirinya
                if ($this->user()?->adalahPeminjam()) {
                    $peminjamId = $this->user()->id;
                } else {
                    $validator->errors()->add('peminjam', 'Peminjam harus ditentukan melalui ID pengguna atau NIM.');
                    return;
                }
            }

            // Cari target user peminjam
            $targetUser = $peminjamId
                ? User::find($peminjamId)
                : User::where('nim', $nim)->first();

            if (! $targetUser) {
                $validator->errors()->add('peminjam', 'Pengguna peminjam tidak ditemukan.');
                return;
            }

            // 2. Validasi target harus memiliki role peminjam
            if (! $targetUser->adalahPeminjam()) {
                $validator->errors()->add('peminjam', 'Pengguna yang dipilih harus memiliki peran peminjam.');
                return;
            }

            // 3. Hak akses: Peminjam hanya boleh membuat untuk dirinya sendiri
            $currentUser = $this->user();
            if ($currentUser && $currentUser->adalahPeminjam() && $currentUser->id !== $targetUser->id) {
                throw new AuthorizationException('Akses ditolak. Mahasiswa/peminjam hanya dapat membuat peminjaman untuk dirinya sendiri.');
            }

            // Simpan target user ke request attribute agar controller tidak perlu query ulang
            $this->attributes->set('target_peminjam', $targetUser);

            // 4. Validasi batas pengembalian
            $batasKembali = $this->input('batas_kembali') ?: $this->input('batas_pengembalian');
            if (! $batasKembali) {
                $validator->errors()->add('batas_pengembalian', 'Batas pengembalian wajib diisi.');
                return;
            }

            $tanggalPinjam = $this->input('tanggal_pinjam') ?: now()->toDateString();
            if ($batasKembali < $tanggalPinjam) {
                $validator->errors()->add('batas_pengembalian', 'Batas pengembalian tidak boleh sebelum tanggal pinjam.');
            }
        });
    }

    /**
     * Dapatkan user peminjam yang sudah tervalidasi.
     */
    public function getTargetPeminjam(): User
    {
        return $this->attributes->get('target_peminjam');
    }

    /**
     * Dapatkan tanggal pinjam tervalidasi.
     */
    public function getTanggalPinjam(): string
    {
        return $this->input('tanggal_pinjam') ?: now()->toDateString();
    }

    /**
     * Dapatkan batas kembali tervalidasi.
     */
    public function getBatasKembali(): string
    {
        return $this->input('batas_kembali') ?: $this->input('batas_pengembalian');
    }
}

