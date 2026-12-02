<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MathCaptchaService
{
    public const int TTL_SECONDS = 300;

    private const string CACHE_PREFIX = 'math_captcha:';

    /**
     * Buat tantangan matematika acak beserta token sekali pakai dan gambar SVG.
     *
     * @return array{captcha_token: string, image_svg: string, expires_in: int}
     */
    public function generate(): array
    {
        $useAddition = random_int(0, 1) === 1;

        if ($useAddition) {
            $a = random_int(1, 20);
            $b = random_int(1, 20);
            $operator = '+';
            $answer = $a + $b;
        } else {
            $a = random_int(2, 20);
            $b = random_int(1, $a);
            $operator = '-';
            $answer = $a - $b;
        }

        $expression = "{$a} {$operator} {$b} = ?";
        $token = (string) Str::uuid();

        Cache::put(
            self::CACHE_PREFIX . $token,
            (string) $answer,
            now()->addSeconds(self::TTL_SECONDS)
        );

        return [
            'captcha_token' => $token,
            'image_svg' => $this->renderSvgDataUri($expression),
            'expires_in' => self::TTL_SECONDS,
        ];
    }

    /**
     * Verifikasi jawaban pengguna dan hanguskan token (anti-replay).
     */
    public function verify(string $token, string|int|null $answer): bool
    {
        $normalizedToken = trim($token);
        $normalizedAnswer = trim((string) ($answer ?? ''));

        if ($normalizedToken === '' || ! preg_match('/^-?\d+$/', $normalizedAnswer)) {
            return false;
        }

        // Ambil dan langsung hapus token dari cache agar tidak dapat dipakai ulang
        $expected = Cache::pull(self::CACHE_PREFIX . $normalizedToken);

        if ($expected === null) {
            return false;
        }

        return (int) $normalizedAnswer === (int) $expected;
    }

    /**
     * Render ekspresi matematika menjadi data URI SVG dengan noise visual ringan.
     */
    private function renderSvgDataUri(string $expression): string
    {
        $width = 180;
        $height = 50;
        $palette = ['#1e293b', '#312e81', '#3730a3', '#0f172a', '#4338ca'];

        $noiseLines = '';
        for ($i = 0; $i < 4; $i++) {
            $x1 = random_int(0, 40);
            $y1 = random_int(5, $height - 5);
            $x2 = random_int($width - 40, $width);
            $y2 = random_int(5, $height - 5);
            $noiseLines .= sprintf(
                '<line x1="%d" y1="%d" x2="%d" y2="%d" stroke="#cbd5e1" stroke-width="1.2" stroke-linecap="round"/>',
                $x1,
                $y1,
                $x2,
                $y2
            );
        }

        $noiseDots = '';
        for ($i = 0; $i < 12; $i++) {
            $cx = random_int(8, $width - 8);
            $cy = random_int(6, $height - 6);
            $r = random_int(1, 2);
            $noiseDots .= sprintf(
                '<circle cx="%d" cy="%d" r="%d" fill="#94a3b8" opacity="0.45"/>',
                $cx,
                $cy,
                $r
            );
        }

        // Gambar per karakter dengan sedikit rotasi dan variasi posisi vertikal
        $chars = str_split(str_replace(' ', '', $expression));
        $count = count($chars);
        $startX = 18;
        $stepX = (int) floor(($width - 36) / max(1, $count - 1));
        $textNodes = '';

        foreach ($chars as $idx => $char) {
            $x = $startX + ($idx * $stepX);
            $y = random_int(30, 35);
            $angle = random_int(-12, 12);
            $color = $palette[array_rand($palette)];
            $escaped = htmlspecialchars($char, ENT_XML1, 'UTF-8');

            $textNodes .= sprintf(
                '<text x="%d" y="%d" fill="%s" font-family="monospace, sans-serif" font-size="21" font-weight="700" text-anchor="middle" transform="rotate(%d %d %d)">%s</text>',
                $x,
                $y,
                $color,
                $angle,
                $x,
                $y,
                $escaped
            );
        }

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">'
            . '<rect width="100%%" height="100%%" rx="8" fill="#f8fafc"/>'
            . '%s%s%s'
            . '</svg>',
            $width,
            $height,
            $width,
            $height,
            $noiseLines,
            $noiseDots,
            $textNodes
        );

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
