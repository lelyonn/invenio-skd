<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\MathCaptchaService;
use Illuminate\Http\JsonResponse;

class CaptchaController extends Controller
{
    /**
     * Hasilkan tantangan Math Logic CAPTCHA baru untuk form pengajuan publik.
     */
    public function generate(MathCaptchaService $captcha): JsonResponse
    {
        return $this->successResponse(
            $captcha->generate(),
            'Tantangan verifikasi matematika berhasil dibuat.'
        );
    }
}
