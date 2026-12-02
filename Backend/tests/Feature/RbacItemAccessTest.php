<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RbacItemAccessTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $staff;
    private User $petugas;
    private Category $category;
    private Item $item;
    private string $honeypotLogPath;
    private ?string $originalHoneypotContent = null;
    private bool $honeypotExisted = false;

    protected function setUp(): void
    {
        parent::setUp();

        $this->honeypotLogPath = storage_path('logs/honeypot.log');
        $this->honeypotExisted = File::exists($this->honeypotLogPath);
        if ($this->honeypotExisted) {
            $this->originalHoneypotContent = File::get($this->honeypotLogPath);
        }

        $this->admin = User::create([
            'nama' => 'Admin Kantor',
            'email' => 'admin.rbac@invenio.test',
            'password' => 'password',
            'role' => User::ROLE_ADMIN,
        ]);

        $this->staff = User::create([
            'nama' => 'Staff Umum',
            'email' => 'staff.rbac@invenio.test',
            'password' => 'password',
            'role' => User::ROLE_STAFF,
        ]);

        $this->petugas = User::create([
            'nama' => 'Petugas Gudang',
            'email' => 'petugas.rbac@invenio.test',
            'password' => 'password',
            'role' => User::ROLE_PETUGAS,
        ]);

        $this->category = Category::create([
            'nama' => 'Kamera Siaran',
            'kode' => 'CAM',
            'urutan_terakhir' => 0,
        ]);

        $this->item = Item::create([
            'nama' => 'Sony PXW-Z190',
            'category_id' => $this->category->id,
            'total_stok' => 3,
            'stok_tersedia' => 3,
            'stok_perbaikan' => 0,
            'lokasi' => 'Rak A1',
            'kondisi' => Item::KONDISI_BAIK,
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->honeypotExisted) {
            File::put($this->honeypotLogPath, $this->originalHoneypotContent ?? '');
        } elseif (File::exists($this->honeypotLogPath)) {
            File::delete($this->honeypotLogPath);
        }

        parent::tearDown();
    }

    public function test_users_table_has_role_column_defaulting_to_staff_and_fillable(): void
    {
        $this->assertTrue(Schema::hasColumn('users', 'role'));

        $defaultUser = User::create([
            'nama' => 'Default Staff User',
            'email' => 'default.staff@invenio.test',
            'password' => 'password',
        ]);

        $this->assertSame('staff', $defaultUser->fresh()->role);
        $this->assertContains('role', (new User)->getFillable());
    }

    public function test_auth_login_and_me_endpoints_return_user_role(): void
    {
        $loginAdmin = $this->postJson('/api/v1/auth/login/staff', [
            'email' => $this->admin->email,
            'password' => 'password',
        ]);
        $loginAdmin->assertStatus(200)
            ->assertJsonPath('data.user.role', 'admin');

        $loginStaff = $this->postJson('/api/v1/auth/login/staff', [
            'email' => $this->staff->email,
            'password' => 'password',
        ]);
        $loginStaff->assertStatus(200)
            ->assertJsonPath('data.user.role', 'staff');

        $staffToken = $loginStaff->json('data.token');
        $meResponse = $this->withToken($staffToken)->getJson('/api/v1/auth/me');
        $meResponse->assertStatus(200)
            ->assertJsonPath('data.role', 'staff');
    }

    public function test_both_admin_and_staff_can_read_items_and_movements(): void
    {
        foreach ([$this->admin, $this->staff] as $user) {
            $this->actingAs($user)
                ->getJson('/api/v1/items')
                ->assertStatus(200)
                ->assertJsonPath('success', true);

            $this->actingAs($user)
                ->getJson("/api/v1/items/{$this->item->id}")
                ->assertStatus(200)
                ->assertJsonPath('data.id', $this->item->id);

            $this->actingAs($user)
                ->getJson("/api/v1/items/{$this->item->id}/movements")
                ->assertStatus(200)
                ->assertJsonPath('success', true);
        }
    }

    public function test_admin_can_create_update_and_delete_items(): void
    {
        $createResponse = $this->actingAs($this->admin)
            ->postJson('/api/v1/items', [
                'nama' => 'Blackmagic Pocket 6K',
                'category_id' => $this->category->id,
                'total_stok' => 2,
                'lokasi' => 'Rak A2',
                'kondisi' => Item::KONDISI_BAIK,
            ]);

        $createResponse->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.nama', 'Blackmagic Pocket 6K');

        $updatePut = $this->actingAs($this->admin)
            ->putJson("/api/v1/items/{$this->item->id}", [
                'nama' => 'Sony PXW-Z190 Updated',
                'lokasi' => 'Rak B1',
            ]);

        $updatePut->assertStatus(200)
            ->assertJsonPath('data.nama', 'Sony PXW-Z190 Updated');

        $updatePatch = $this->actingAs($this->admin)
            ->patchJson("/api/v1/items/{$this->item->id}", [
                'lokasi' => 'Rak B2',
            ]);

        $updatePatch->assertStatus(200)
            ->assertJsonPath('data.lokasi', 'Rak B2');

        $deleteResponse = $this->actingAs($this->admin)
            ->deleteJson("/api/v1/items/{$this->item->id}");

        $deleteResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('items', ['id' => $this->item->id]);
    }

    public function test_staff_and_petugas_are_blocked_with_403_on_item_mutations_and_single_line_json_log_is_written(): void
    {
        if (File::exists($this->honeypotLogPath)) {
            File::put($this->honeypotLogPath, '');
        }

        // 1. Staff POST /api/v1/items -> 403 + 1 line NDJSON
        $postResponse = $this->actingAs($this->staff)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.55'])
            ->withHeaders(['User-Agent' => 'RBAC-Test-Agent/1.0'])
            ->postJson('/api/v1/items', [
                'nama' => 'Unauthorized Camera',
                'category_id' => $this->category->id,
                'total_stok' => 1,
                'lokasi' => 'Rak X',
                'kondisi' => Item::KONDISI_BAIK,
            ]);

        $postResponse->assertStatus(403)
            ->assertJsonPath('success', false);
        $this->assertDatabaseMissing('items', ['nama' => 'Unauthorized Camera']);

        // 2. Staff PUT /api/v1/items/{item} -> 403
        $this->actingAs($this->staff)
            ->withServerVariables(['REMOTE_ADDR' => '203.0.113.56'])
            ->putJson("/api/v1/items/{$this->item->id}", ['nama' => 'Hacked Name'])
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 3. Staff PATCH /api/v1/items/{item} -> 403
        $this->actingAs($this->staff)
            ->patchJson("/api/v1/items/{$this->item->id}", ['lokasi' => 'Hacked Rack'])
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 4. Staff DELETE /api/v1/items/{item} -> 403
        $this->actingAs($this->staff)
            ->deleteJson("/api/v1/items/{$this->item->id}")
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        // 5. Petugas POST /api/v1/items -> 403
        $this->actingAs($this->petugas)
            ->postJson('/api/v1/items', [
                'nama' => 'Petugas Camera',
                'category_id' => $this->category->id,
                'total_stok' => 1,
                'lokasi' => 'Rak Y',
                'kondisi' => Item::KONDISI_BAIK,
            ])
            ->assertStatus(403)
            ->assertJsonPath('success', false);

        $this->assertDatabaseHas('items', [
            'id' => $this->item->id,
            'nama' => 'Sony PXW-Z190',
        ]);

        // Verifikasi log 1 baris JSON valid (single-line NDJSON) per event di honeypot.log
        $this->assertFileExists($this->honeypotLogPath);
        $rawContent = File::get($this->honeypotLogPath);
        $lines = array_values(array_filter(
            preg_split("/\r\n|\n|\r/", $rawContent),
            fn (string $line) => trim($line) !== ''
        ));

        $this->assertCount(5, $lines);

        foreach ($lines as $line) {
            $decoded = json_decode($line, true);
            $this->assertSame(JSON_ERROR_NONE, json_last_error(), "Line is not valid single-line JSON: {$line}");
            $this->assertIsArray($decoded);
            $this->assertArrayHasKey('timestamp', $decoded);
            $this->assertSame('invenio-skd', $decoded['app']);
            $this->assertSame('honeypot-tracker', $decoded['source']);
            $this->assertSame('auth_fail_rbac', $decoded['event_type']);
            $this->assertContains($decoded['severity'], ['info', 'warning', 'high', 'critical']);
            $this->assertArrayHasKey('email', $decoded);
            $this->assertArrayHasKey('ip', $decoded);
            $this->assertArrayHasKey('method', $decoded);
            $this->assertArrayHasKey('endpoint', $decoded);
            $this->assertArrayHasKey('trap_field', $decoded);
            $this->assertArrayHasKey('reason', $decoded);
            $this->assertArrayHasKey('user_agent', $decoded);
        }

        $firstLog = json_decode($lines[0], true);
        $this->assertSame($this->staff->email, $firstLog['email']);
        $this->assertSame('203.0.113.55', $firstLog['ip']);
        $this->assertSame('POST', $firstLog['method']);
        $this->assertSame('/api/v1/items', $firstLog['endpoint']);
        $this->assertNull($firstLog['trap_field']);
        $this->assertSame('RBAC-Test-Agent/1.0', $firstLog['user_agent']);
    }
}
