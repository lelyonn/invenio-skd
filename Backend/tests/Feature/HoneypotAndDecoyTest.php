<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HoneypotAndDecoyTest extends TestCase
{
    use RefreshDatabase;

    private string $honeypotLogPath;
    private ?string $originalContent = null;
    private bool $existed = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->honeypotLogPath = storage_path('logs/honeypot.log');
        if (file_exists($this->honeypotLogPath)) {
            $this->existed = true;
            $this->originalContent = file_get_contents($this->honeypotLogPath) ?: '';
        }
        @unlink($this->honeypotLogPath);
    }

    protected function tearDown(): void
    {
        if ($this->existed) {
            file_put_contents($this->honeypotLogPath, $this->originalContent ?? '');
        } else {
            @unlink($this->honeypotLogPath);
        }

        parent::tearDown();
    }

    public function test_api_decoy_route_returns_404_and_writes_ndjson_log(): void
    {
        $response = $this->withHeaders([
            'User-Agent' => 'DecoyScanner/1.0',
        ])->getJson('/api/v1/debug/env');

        $response->assertStatus(404)
            ->assertJsonPath('success', false);

        $entry = $this->readLastLogEntry();
        $this->assertSame('invenio-skd', $entry['app']);
        $this->assertSame('honeypot-tracker', $entry['source']);
        $this->assertSame('decoy_route', $entry['event_type']);
        $this->assertSame('high', $entry['severity']);
        $this->assertSame('/api/v1/debug/env', $entry['endpoint']);
        $this->assertSame('GET', $entry['method']);
        $this->assertNull($entry['trap_field']);
        $this->assertSame('DecoyScanner/1.0', $entry['user_agent']);
        $this->assertArrayHasKey('timestamp', $entry);
        $this->assertArrayHasKey('ip', $entry);
        $this->assertArrayHasKey('reason', $entry);
    }

    public function test_web_decoy_route_returns_404_and_logs_event(): void
    {
        $this->get('/wp-login.php')->assertStatus(404);

        $entry = $this->readLastLogEntry();
        $this->assertSame('decoy_route', $entry['event_type']);
        $this->assertSame('/wp-login.php', $entry['endpoint']);

        $this->get('/.git/config')->assertStatus(404);
        $entry = $this->readLastLogEntry();
        $this->assertSame('/.git/config', $entry['endpoint']);

        $this->get('/telescope')->assertStatus(404);
        $entry = $this->readLastLogEntry();
        $this->assertSame('/telescope', $entry['endpoint']);

        $this->getJson('/api/v1/phpinfo')->assertStatus(404);
        $entry = $this->readLastLogEntry();
        $this->assertSame('/api/v1/phpinfo', $entry['endpoint']);
    }

    public function test_frontend_decoy_beacon_records_target_path(): void
    {
        $this->postJson('/api/v1/decoy', [
            'target_path' => '/admin-panel',
        ])->assertStatus(404);

        $entry = $this->readLastLogEntry();
        $this->assertSame('decoy_route', $entry['event_type']);
        $this->assertSame('/admin-panel', $entry['endpoint']);
    }

    public function test_honeypot_form_trap_blocks_login_when_filled(): void
    {
        $response = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'bot@example.com',
            'password' => 'secret123',
            'company_website' => 'https://spam-bot.test',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $entry = $this->readLastLogEntry();
        $this->assertSame('honeypot_form', $entry['event_type']);
        $this->assertSame('high', $entry['severity']);
        $this->assertSame('bot@example.com', $entry['email']);
        $this->assertSame('company_website', $entry['trap_field']);
        $this->assertSame('/api/v1/auth/login/staff', $entry['endpoint']);
    }

    public function test_honeypot_form_trap_blocks_guest_loan_when_filled(): void
    {
        $response = $this->postJson('/api/v1/public/loans', [
            'nip' => 'TTV-123',
            'company_website' => 'https://bot.example',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('success', false);

        $entry = $this->readLastLogEntry();
        $this->assertSame('honeypot_form', $entry['event_type']);
        $this->assertSame('company_website', $entry['trap_field']);
        $this->assertSame('/api/v1/public/loans', $entry['endpoint']);
    }

    public function test_empty_honeypot_field_does_not_trigger_trap(): void
    {
        $response = $this->postJson('/api/v1/auth/login/staff', [
            'email' => 'nobody@invenio.test',
            'password' => 'wrong-password',
            'company_website' => '',
        ]);

        // Normal auth failure (401), bukan honeypot trap (422)
        $response->assertStatus(401);

        $entry = $this->readLastLogEntry();
        $this->assertNotSame('honeypot_form', $entry['event_type']);
    }

    /**
     * @return array<string, mixed>
     */
    private function readLastLogEntry(): array
    {
        $this->assertFileExists($this->honeypotLogPath);
        $lines = file($this->honeypotLogPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        $this->assertNotEmpty($lines);

        $decoded = json_decode((string) end($lines), true);
        $this->assertIsArray($decoded);

        return $decoded;
    }
}
