<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class TwoFactorAuthTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private User $peminjam;

    private string $honeypotLogPath;

    private ?string $originalHoneypotLog = null;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->honeypotLogPath = storage_path('logs/honeypot.log');
        if (file_exists($this->honeypotLogPath)) {
            $this->originalHoneypotLog = file_get_contents($this->honeypotLogPath) ?: '';
        }
        @file_put_contents($this->honeypotLogPath, '');

        $this->staff = User::create([
            'nama' => 'Muhammad Zaki',
            'email' => 'zaki@invenio.test',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->peminjam = User::create([
            'nama' => 'Aditya Pratama',
            'nim' => '2201101024',
            'password' => Hash::make('password123'),
            'role' => User::ROLE_PEMINJAM,
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->originalHoneypotLog !== null) {
            @file_put_contents($this->honeypotLogPath, $this->originalHoneypotLog);
        } elseif (file_exists($this->honeypotLogPath)) {
            @unlink($this->honeypotLogPath);
        }

        parent::tearDown();
    }

    /**
     * Helper: aktifkan 2FA lengkap melalui endpoint setup + confirm.
     *
     * @return array{secret: string, recovery_codes: list<string>, slice: int}
     */
    private function enableTwoFactorForUser(User $user): array
    {
        $token = $user->createToken('staff_token', ['*'])->plainTextToken;

        $setupResponse = $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/setup')
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => ['secret', 'otpauth_url', 'qr_svg', 'qr_data_uri'],
            ]);

        $secret = $setupResponse->json('data.secret');

        $google2fa = new Google2FA();
        $slice = (int) floor(now()->timestamp / 30);
        $otp = $google2fa->oathTotp($secret, $slice);

        $confirmResponse = $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/confirm', ['code' => $otp])
            ->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.two_factor_enabled', true);

        return [
            'secret' => $secret,
            'recovery_codes' => $confirmResponse->json('data.recovery_codes'),
            'slice' => $slice,
        ];
    }

    /**
     * Helper: baca baris JSON terbaru dari honeypot.log dan pastikan setiap baris adalah NDJSON valid.
     *
     * @return list<array<string, mixed>>
     */
    private function readHoneypotEvents(): array
    {
        $this->assertFileExists($this->honeypotLogPath);
        $content = trim((string) file_get_contents($this->honeypotLogPath));
        if ($content === '') {
            return [];
        }

        $lines = explode("\n", str_replace("\r\n", "\n", $content));
        $events = [];

        foreach ($lines as $line) {
            $decoded = json_decode($line, true);
            $this->assertIsArray($decoded, 'Setiap baris di honeypot.log harus berupa 1 baris JSON valid.');
            $this->assertArrayHasKey('timestamp', $decoded);
            $this->assertSame('invenio-skd', $decoded['app']);
            $this->assertSame('honeypot-tracker', $decoded['source']);
            $this->assertArrayHasKey('event_type', $decoded);
            $this->assertArrayHasKey('severity', $decoded);
            $this->assertArrayHasKey('email', $decoded);
            $this->assertArrayHasKey('ip', $decoded);
            $this->assertArrayHasKey('method', $decoded);
            $this->assertArrayHasKey('endpoint', $decoded);
            $this->assertNull($decoded['trap_field']);
            $this->assertArrayHasKey('reason', $decoded);
            $this->assertArrayHasKey('user_agent', $decoded);
            $events[] = $decoded;
        }

        return $events;
    }

    public function test_setup_and_confirm_2fa_encrypts_secret_and_hashes_recovery_codes(): void
    {
        $token = $this->staff->createToken('staff_token', ['*'])->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/v1/auth/2fa/status')
            ->assertStatus(200)
            ->assertJsonPath('data.two_factor_enabled', false);

        $setup = $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/setup')
            ->assertStatus(200);

        $secret = $setup->json('data.secret');
        $this->assertNotEmpty($secret);
        $this->assertStringContainsString('otpauth://totp/', $setup->json('data.otpauth_url'));
        $this->assertStringContainsString('<svg', $setup->json('data.qr_svg'));
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $setup->json('data.qr_data_uri'));

        // Secret di database wajib terenkripsi, bukan plaintext
        $rawSecretInDb = DB::table('users')->where('id', $this->staff->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $rawSecretInDb);
        $this->assertNull(DB::table('users')->where('id', $this->staff->id)->value('two_factor_confirmed_at'));

        // Konfirmasi dengan OTP invalid ditolak (422)
        $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/confirm', ['code' => '000000'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Konfirmasi dengan OTP valid mengaktifkan 2FA & mengembalikan recovery codes plaintext sekali saja
        $slice = (int) floor(now()->timestamp / 30);
        $validOtp = (new Google2FA())->oathTotp($secret, $slice);

        $confirm = $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/confirm', ['code' => $validOtp])
            ->assertStatus(200)
            ->assertJsonPath('data.two_factor_enabled', true);

        $plainRecoveryCodes = $confirm->json('data.recovery_codes');
        $this->assertCount(8, $plainRecoveryCodes);

        // Pastikan recovery codes di DB tersimpan dalam bentuk hash (bukan plaintext)
        $this->staff->refresh();
        $this->assertTrue($this->staff->hasTwoFactorEnabled());
        $this->assertSame($slice, $this->staff->two_factor_last_used_slice);
        $this->assertCount(8, $this->staff->two_factor_recovery_codes);
        $this->assertNotSame($plainRecoveryCodes[0], $this->staff->two_factor_recovery_codes[0]);
        $this->assertTrue(Hash::check($plainRecoveryCodes[0], $this->staff->two_factor_recovery_codes[0]));

        // /auth/me dan /auth/2fa/status harus menampilkan two_factor_enabled = true
        $this->withToken($token)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.two_factor_enabled', true);
    }

    public function test_login_without_2fa_remains_normal_and_backward_compatible(): void
    {
        $staffLogin = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ]);

        $staffLogin->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'zaki@invenio.test')
            ->assertJsonPath('data.user.two_factor_enabled', false)
            ->assertJsonMissingPath('data.requires_2fa');

        $this->assertNotEmpty($staffLogin->json('data.token'));

        $peminjamLogin = $this->postJson('/api/v1/auth/login/peminjam', [
            'nim' => '2201101024',
            'password' => 'password123',
        ]);

        $peminjamLogin->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.nim', '2201101024')
            ->assertJsonPath('data.user.two_factor_enabled', false);
    }

    public function test_login_with_2fa_returns_challenge_token_and_blocks_bypass_on_protected_endpoints(): void
    {
        $this->enableTwoFactorForUser($this->staff);

        $loginResponse = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.requires_2fa', true)
            ->assertJsonMissingPath('data.token');

        $challengeToken = $loginResponse->json('data.challenge_token');
        $this->assertNotEmpty($challengeToken);

        // Proteksi anti-bypass: challenge_token WAJIB ditolak (403) pada endpoint terproteksi lain
        $this->withToken($challengeToken)
            ->getJson('/api/v1/dashboard/summary')
            ->assertStatus(403);

        $this->withToken($challengeToken)
            ->getJson('/api/v1/loans')
            ->assertStatus(403);

        $this->withToken($challengeToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(403);

        $this->withToken($challengeToken)
            ->postJson('/api/v1/auth/2fa/setup')
            ->assertStatus(403);

        $this->withToken($challengeToken)
            ->postJson('/api/v1/items', ['nama' => 'Bypass Camera'])
            ->assertStatus(403);

        $events = $this->readHoneypotEvents();
        $this->assertNotEmpty($events);
        $this->assertSame('high', $events[0]['severity']);
        $this->assertStringStartsWith('login_fail', $events[0]['event_type']);
        $this->assertSame('zaki@invenio.test', $events[0]['email']);
    }

    public function test_valid_otp_issues_full_access_token_and_writes_success_log(): void
    {
        $setup = $this->enableTwoFactorForUser($this->staff);

        // Geser 30 detik agar masuk blok TOTP baru setelah konfirmasi
        $this->travel(35)->seconds();

        $login = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $challengeToken = $login->json('data.challenge_token');
        $slice = (int) floor(now()->timestamp / 30);
        $otp = (new Google2FA())->oathTotp($setup['secret'], $slice);

        $verify = $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $challengeToken,
            'code' => $otp,
        ]);

        $verify->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.email', 'zaki@invenio.test')
            ->assertJsonPath('data.user.two_factor_enabled', true);

        $fullToken = $verify->json('data.token');
        $this->assertNotEmpty($fullToken);

        // Token penuh dapat mengakses endpoint terproteksi
        $this->withToken($fullToken)
            ->getJson('/api/v1/auth/me')
            ->assertStatus(200)
            ->assertJsonPath('data.email', 'zaki@invenio.test');

        // Challenge token tidak dapat dipakai lagi setelah selesai
        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $challengeToken,
            'code' => $otp,
        ])->assertStatus(401);

        $events = $this->readHoneypotEvents();
        $this->assertSame('login_success_2fa', $events[0]['event_type']);
        $this->assertSame('info', $events[0]['severity']);
        $this->assertSame('zaki@invenio.test', $events[0]['email']);
        $this->assertSame('/api/v1/auth/2fa/verify', $events[0]['endpoint']);
    }

    public function test_wrong_otp_is_rejected_and_logged_to_honeypot(): void
    {
        $this->enableTwoFactorForUser($this->staff);

        $login = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $login->json('data.challenge_token'),
            'code' => '999999',
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $events = $this->readHoneypotEvents();
        $this->assertCount(1, $events);
        $this->assertStringStartsWith('login_fail', $events[0]['event_type']);
        $this->assertSame('warning', $events[0]['severity']);
        $this->assertSame('zaki@invenio.test', $events[0]['email']);
    }

    public function test_expired_otp_is_rejected_and_logged(): void
    {
        $setup = $this->enableTwoFactorForUser($this->staff);
        $this->travel(35)->seconds();

        $login = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        // OTP dibuat pada slice 4 blok waktu lalu (120 detik yang lalu -> di luar window=1)
        $expiredSlice = (int) floor(now()->timestamp / 30) - 4;
        $expiredOtp = (new Google2FA())->oathTotp($setup['secret'], $expiredSlice);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $login->json('data.challenge_token'),
            'code' => $expiredOtp,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $events = $this->readHoneypotEvents();
        $this->assertCount(1, $events);
        $this->assertStringStartsWith('login_fail', $events[0]['event_type']);
        $this->assertSame('warning', $events[0]['severity']);
        $this->assertStringContainsString('kedaluwarsa', strtolower($events[0]['reason']));
    }

    public function test_replay_attack_same_otp_twice_in_same_30s_window_is_rejected(): void
    {
        $setup = $this->enableTwoFactorForUser($this->staff);
        $this->travel(35)->seconds();

        // Login pertama -> berhasil verifikasi OTP
        $login1 = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $sameSlice = (int) floor(now()->timestamp / 30);
        $otp = (new Google2FA())->oathTotp($setup['secret'], $sameSlice);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $login1->json('data.challenge_token'),
            'code' => $otp,
        ])->assertStatus(200);

        // Login kedua dalam blok 30 detik yang sama -> replay OTP yang sama wajib ditolak!
        $login2 = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $login2->json('data.challenge_token'),
            'code' => $otp,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        $events = $this->readHoneypotEvents();
        $this->assertCount(2, $events);
        $this->assertSame('login_success_2fa', $events[0]['event_type']);
        $this->assertStringStartsWith('login_fail', $events[1]['event_type']);
        $this->assertSame('high', $events[1]['severity']);
        $this->assertStringContainsString('replay', strtolower($events[1]['reason']));
    }

    public function test_expired_challenge_token_over_5_minutes_is_rejected(): void
    {
        $setup = $this->enableTwoFactorForUser($this->staff);

        $login = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $challengeToken = $login->json('data.challenge_token');

        // Lewati masa berlaku challenge_token (5 menit -> majukan 6 menit)
        $this->travel(6)->minutes();

        $slice = (int) floor(now()->timestamp / 30);
        $otp = (new Google2FA())->oathTotp($setup['secret'], $slice);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $challengeToken,
            'code' => $otp,
        ])->assertStatus(401)
            ->assertJsonPath('success', false);

        $events = $this->readHoneypotEvents();
        $this->assertCount(1, $events);
        $this->assertStringStartsWith('login_fail', $events[0]['event_type']);
        $this->assertSame('high', $events[0]['severity']);
    }

    public function test_recovery_code_is_single_use_only(): void
    {
        $setup = $this->enableTwoFactorForUser($this->staff);
        $recoveryCode = $setup['recovery_codes'][0];

        // Pemakaian pertama: berhasil
        $login1 = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $login1->json('data.challenge_token'),
            'code' => $recoveryCode,
        ])->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->staff->refresh();
        $this->assertCount(7, $this->staff->two_factor_recovery_codes);

        // Pemakaian kedua recovery code yang sama: wajib ditolak
        $login2 = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200);

        $this->postJson('/api/v1/auth/2fa/verify', [
            'challenge_token' => $login2->json('data.challenge_token'),
            'code' => $recoveryCode,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_disable_2fa_requires_valid_password_and_otp(): void
    {
        $setup = $this->enableTwoFactorForUser($this->staff);
        $token = $this->staff->createToken('staff_token', ['*'])->plainTextToken;

        $this->travel(35)->seconds();
        $slice = (int) floor(now()->timestamp / 30);
        $validOtp = (new Google2FA())->oathTotp($setup['secret'], $slice);

        // Password salah -> ditolak (422)
        $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/disable', [
                'password' => 'salah-password',
                'code' => $validOtp,
            ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // OTP salah -> ditolak (422)
        $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/disable', [
                'password' => 'password123',
                'code' => '000000',
            ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // Password + OTP valid -> berhasil menonaktifkan 2FA
        $this->withToken($token)
            ->postJson('/api/v1/auth/2fa/disable', [
                'password' => 'password123',
                'code' => $validOtp,
            ])->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.two_factor_enabled', false);

        $this->staff->refresh();
        $this->assertFalse($this->staff->hasTwoFactorEnabled());
        $this->assertNull($this->staff->two_factor_secret);
        $this->assertNull($this->staff->two_factor_recovery_codes);
        $this->assertNull($this->staff->two_factor_confirmed_at);

        // Setelah dinonaktifkan, login kembali normal tanpa 2FA
        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonMissingPath('data.requires_2fa')
            ->assertJsonPath('data.user.two_factor_enabled', false);
    }

    public function test_account_lockout_integrates_with_2fa_without_premature_success_log(): void
    {
        $this->enableTwoFactorForUser($this->staff);

        // 2 kali salah password -> counter lockout bertambah, lalu saat password benar harus reset counter
        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'wrong-pass-1',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'wrong-pass-2',
        ])->assertStatus(401);

        $this->assertDatabaseHas('login_lockouts', [
            'identifier' => 'zaki@invenio.test',
            'attempts' => 2,
        ]);

        // Password benar -> masuk tahap challenge 2FA & counter lockout ter-reset tanpa mencatat login_success dulu
        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'password123',
        ])->assertStatus(200)
            ->assertJsonPath('data.requires_2fa', true);

        $this->assertDatabaseHas('login_lockouts', [
            'identifier' => 'zaki@invenio.test',
            'attempts' => 0,
        ]);

        $events = $this->readHoneypotEvents();
        $eventTypes = array_column($events, 'event_type');
        $this->assertNotContains('login_success', $eventTypes);
        $this->assertNotContains('login_success_2fa', $eventTypes);

        // Percobaan salah beruntun ke-3 memicu progressive delay (429) dari LoginSecurityService
        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'wrong-1',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'wrong-2',
        ])->assertStatus(401);

        $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'zaki@invenio.test',
            'password' => 'wrong-3',
        ])->assertStatus(429)
            ->assertJsonPath('is_locked', false);
    }
}
