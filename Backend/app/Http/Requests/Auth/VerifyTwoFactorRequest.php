<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class VerifyTwoFactorRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diizinkan membuat permintaan ini.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Izinkan challenge_token dikirim lewat body maupun Bearer header dan normalisasi kode.
     */
    protected function prepareForValidation(): void
    {
        $merged = [];

        if (! $this->filled('challenge_token') && $this->bearerToken()) {
            $merged['challenge_token'] = $this->bearerToken();
        }

        if ($this->has('code') && is_string($this->input('code'))) {
            $merged['code'] = trim($this->input('code'));
        }

        if (! empty($merged)) {
            $this->merge($merged);
        }
    }

    /**
     * Aturan validasi verifikasi OTP tahap kedua saat login.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ];
    }

    /**
     * Pesan kesalahan kustom dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'challenge_token.required' => 'Challenge token 2FA wajib disertakan.',
            'code.required' => 'Kode OTP atau recovery code wajib diisi.',
            'code.min' => 'Kode minimal terdiri dari 6 karakter.',
        ];
    }
}
