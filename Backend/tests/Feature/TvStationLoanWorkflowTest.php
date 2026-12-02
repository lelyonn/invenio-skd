<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Item;
use App\Models\Loan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class TvStationLoanWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $petugas;
    protected Item $kamera;

    protected function setUp(): void
    {
        parent::setUp();

        // Buat akun Admin Kantor & Admin Gudang (Petugas)
        $this->admin = User::create([
            'nama' => 'Admin Operasional Kantor',
            'email' => 'admin@invenio.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_ADMIN,
        ]);

        $this->petugas = User::create([
            'nama' => 'Petugas Gudang Alat',
            'email' => 'gudang@invenio.test',
            'password' => bcrypt('password'),
            'role' => User::ROLE_PETUGAS,
        ]);

        // Buat Kategori & Barang
        $category = Category::create([
            'nama' => 'Kamera & Optik',
            'kode' => 'CAM',
            'urutan_terakhir' => 0,
        ]);

        $this->kamera = Item::create([
            'nama' => 'Sony FX6 Cinema Camera',
            'category_id' => $category->id,
            'total_stok' => 5,
            'stok_tersedia' => 5,
            'stok_perbaikan' => 0,
            'lokasi' => 'Gudang Kamera & Lensa',
            'kondisi' => Item::KONDISI_BAIK,
        ]);
    }

    public function test_public_can_view_items_and_categories_without_token(): void
    {
        $responseItems = $this->getJson('/api/v1/public/items');
        $responseItems->assertStatus(200)
            ->assertJsonPath('success', true);

        $responseCategories = $this->getJson('/api/v1/public/categories');
        $responseCategories->assertStatus(200)
            ->assertJsonPath('success', true);
    }

    public function test_public_captcha_endpoint_returns_token_and_svg(): void
    {
        $response = $this->getJson('/api/v1/public/captcha');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'data' => ['captcha_token', 'image_svg', 'expires_in'],
            ]);

        $token = $response->json('data.captcha_token');
        $imageSvg = $response->json('data.image_svg');

        $this->assertNotEmpty($token);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $imageSvg);
        $this->assertNotNull(Cache::get("math_captcha:{$token}"));
    }

    public function test_guest_can_submit_loan_request_without_deducting_stock(): void
    {
        $captchaRes = $this->getJson('/api/v1/public/captcha')->assertStatus(200);
        $captchaToken = $captchaRes->json('data.captcha_token');
        $captchaAnswer = (int) Cache::get("math_captcha:{$captchaToken}");

        $payload = [
            'nip' => 'TTV-9901',
            'nama' => 'Ahmad Tim Liputan',
            'divisi' => 'News Room',
            'keperluan' => 'Liputan Investigasi Jakarta',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDays(2)->toDateString(),
            'items' => [
                [
                    'item_id' => $this->kamera->id,
                    'jumlah' => 1,
                ],
            ],
            'catatan' => 'Mohon sertakan baterai cadangan',
            'captcha_token' => $captchaToken,
            'captcha_answer' => $captchaAnswer,
        ];

        $response = $this->postJson('/api/v1/public/loans', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Loan::STATUS_DIAJUKAN)
            ->assertJsonPath('data.peminjam_nama', 'Ahmad Tim Liputan')
            ->assertJsonStructure(['surat_permohonan_url', 'surat_url']);

        // Pastikan stok fisik BELUM berkurang
        $this->kamera->refresh();
        $this->assertEquals(5, $this->kamera->stok_tersedia);

        $loan = Loan::where('peminjam_nip', 'TTV-9901')->first();
        $this->assertNotNull($loan);
        $this->assertEquals(Loan::STATUS_DIAJUKAN, $loan->status);

        // Pastikan token captcha langsung hangus (anti-replay)
        $this->assertNull(Cache::get("math_captcha:{$captchaToken}"));

        // Pengajuan ulang menggunakan token yang sama harus ditolak (422)
        $replayResponse = $this->postJson('/api/v1/public/loans', $payload);
        $replayResponse->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_answer']);
    }

    public function test_guest_loan_rejected_when_captcha_is_wrong(): void
    {
        $captchaRes = $this->getJson('/api/v1/public/captcha')->assertStatus(200);
        $captchaToken = $captchaRes->json('data.captcha_token');
        $correctAnswer = (int) Cache::get("math_captcha:{$captchaToken}");

        $payload = [
            'nip' => 'TTV-9909',
            'nama' => 'Bot Penguji',
            'divisi' => 'News Room',
            'keperluan' => 'Uji Keamanan Captcha',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDays(2)->toDateString(),
            'items' => [
                [
                    'item_id' => $this->kamera->id,
                    'jumlah' => 1,
                ],
            ],
            'captcha_token' => $captchaToken,
            'captcha_answer' => $correctAnswer + 99,
        ];

        $response = $this->postJson('/api/v1/public/loans', $payload);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['captcha_answer']);

        $this->assertNull(Loan::where('peminjam_nip', 'TTV-9909')->first());
    }

    public function test_admin_can_approve_loan_request(): void
    {
        $loan = Loan::create([
            'kode_transaksi' => 'TRX-' . now()->format('ymd') . '-101',
            'peminjam_nip' => 'TTV-9902',
            'peminjam_nama' => 'Siti Produser',
            'peminjam_divisi' => 'Creative & Talkshow',
            'keperluan' => 'Syuting Studio 1',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDay()->toDateString(),
            'status' => Loan::STATUS_DIAJUKAN,
        ]);
        $loan->items()->attach($this->kamera->id, ['jumlah' => 1]);

        $response = $this->actingAs($this->admin)
            ->postJson("/api/v1/loans/{$loan->id}/setujui");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Loan::STATUS_DISETUJUI)
            ->assertJsonStructure(['surat_approval_url']);

        $loan->refresh();
        $this->assertEquals(Loan::STATUS_DISETUJUI, $loan->status);
        $this->assertEquals($this->admin->id, $loan->disetujui_oleh);

        // Stok masih utuh
        $this->kamera->refresh();
        $this->assertEquals(5, $this->kamera->stok_tersedia);
    }

    public function test_warehouse_staff_can_handover_items_and_deduct_stock(): void
    {
        $loan = Loan::create([
            'kode_transaksi' => 'TRX-' . now()->format('ymd') . '-102',
            'peminjam_nip' => 'TTV-9903',
            'peminjam_nama' => 'Rian Kameramen',
            'peminjam_divisi' => 'Broadcasting',
            'keperluan' => 'Live Streaming Acara Musik',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_DISETUJUI,
            'disetujui_oleh' => $this->admin->id,
            'disetujui_pada' => now(),
        ]);
        $loan->items()->attach($this->kamera->id, ['jumlah' => 1]);

        // Gudang serah terima fisik barang
        $response = $this->actingAs($this->petugas)
            ->postJson("/api/v1/loans/{$loan->id}/serah-terima");

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Loan::STATUS_DIPINJAM);

        // Stok fisik berkurang 1
        $this->kamera->refresh();
        $this->assertEquals(4, $this->kamera->stok_tersedia);

        $loan->refresh();
        $this->assertEquals(Loan::STATUS_DIPINJAM, $loan->status);
        $this->assertEquals($this->petugas->id, $loan->petugas_id);
    }

    public function test_warehouse_staff_can_verify_return_and_restore_stock(): void
    {
        $loan = Loan::create([
            'kode_transaksi' => 'TRX-' . now()->format('ymd') . '-103',
            'peminjam_nip' => 'TTV-9904',
            'peminjam_nama' => 'Bambang Staf OB',
            'peminjam_divisi' => 'Teknik',
            'keperluan' => 'Maintenance Siaran',
            'tanggal_pinjam' => now()->subDay()->toDateString(),
            'batas_kembali' => now()->toDateString(),
            'status' => Loan::STATUS_DIPINJAM,
            'petugas_id' => $this->petugas->id,
            'diserahkan_pada' => now()->subDay(),
        ]);
        $loan->items()->attach($this->kamera->id, ['jumlah' => 1]);
        $this->kamera->stok_tersedia = 4;
        $this->kamera->save();

        // Pengembalian barang
        $response = $this->actingAs($this->petugas)
            ->postJson("/api/v1/loans/{$loan->id}/verifikasi", [
                'hasil_pemeriksaan' => 'baik_lengkap',
                'catatan' => 'Unit bersih dan lensa mulus',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', Loan::STATUS_SELESAI);

        // Stok fisik pulih kembali ke 5
        $this->kamera->refresh();
        $this->assertEquals(5, $this->kamera->stok_tersedia);

        $loan->refresh();
        $this->assertEquals(Loan::STATUS_SELESAI, $loan->status);
        $this->assertNotNull($loan->tanggal_kembali);
    }

    public function test_surat_permohonan_page_can_be_rendered(): void
    {
        $loan = Loan::create([
            'kode_transaksi' => 'TRX-' . now()->format('ymd') . '-104',
            'peminjam_nip' => 'TTV-9905',
            'peminjam_nama' => 'Diana Presenter',
            'peminjam_divisi' => 'News Talent',
            'keperluan' => 'Shooting Promo Program Baru',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDays(2)->toDateString(),
            'status' => Loan::STATUS_DIAJUKAN,
        ]);
        $loan->items()->attach($this->kamera->id, ['jumlah' => 1]);

        $response = $this->get("/api/v1/public/loans/{$loan->kode_transaksi}/surat-permohonan");

        $response->assertStatus(200)
            ->assertSee('Permohonan Izin Peminjaman Peralatan Produksi')
            ->assertSee($loan->kode_transaksi)
            ->assertSee('Diana Presenter')
            ->assertSee('Sony FX6 Cinema Camera');
    }

    public function test_surat_approval_page_can_be_rendered(): void
    {
        $loan = Loan::create([
            'kode_transaksi' => 'TRX-' . now()->format('ymd') . '-105',
            'peminjam_nip' => 'TTV-9906',
            'peminjam_nama' => 'Doni Editor',
            'peminjam_divisi' => 'Post Production',
            'keperluan' => 'Editing On Location',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDays(1)->toDateString(),
            'status' => Loan::STATUS_DISETUJUI,
            'disetujui_oleh' => $this->admin->id,
            'disetujui_pada' => now(),
        ]);
        $loan->items()->attach($this->kamera->id, ['jumlah' => 1]);

        $response = $this->get("/api/v1/public/loans/{$loan->kode_transaksi}/surat-approval");

        $response->assertStatus(200)
            ->assertSee('PENGELUARAN BARANG GUDANG')
            ->assertSee('TELAH DISETUJUI & DITERBITKAN OLEH ADMIN KANTOR', false)
            ->assertSee($loan->kode_transaksi)
            ->assertSee('Doni Editor')
            ->assertSee('Sony FX6 Cinema Camera');
    }

    public function test_legacy_surat_route_fallback_works(): void
    {
        $loan = Loan::create([
            'kode_transaksi' => 'TRX-' . now()->format('ymd') . '-106',
            'peminjam_nip' => 'TTV-9907',
            'peminjam_nama' => 'Eko Lighting',
            'peminjam_divisi' => 'Studio Support',
            'keperluan' => 'Setting Tata Cahaya',
            'tanggal_pinjam' => now()->toDateString(),
            'batas_kembali' => now()->addDays(1)->toDateString(),
            'status' => Loan::STATUS_DIAJUKAN,
        ]);
        $loan->items()->attach($this->kamera->id, ['jumlah' => 1]);

        $response = $this->get("/api/v1/public/loans/{$loan->kode_transaksi}/surat");

        $response->assertStatus(200)
            ->assertSee('Permohonan Izin Peminjaman Peralatan Produksi')
            ->assertSee($loan->kode_transaksi);
    }
}
