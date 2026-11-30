# Invenio API - Panduan & Konvensi Pengembang

## 1. Arsitektur & Lingkup
- **Framework**: Laravel 11 (PHP 8.4)
- **Database**: PostgreSQL (Supabase) via Session Pooler (port 5432)
- **Otentikasi**: Laravel Sanctum (`HasApiTokens`), multi-role: `admin`, `petugas`, `peminjam`.
- **Prefix Route**: Semua endpoint berawalan `/api/v1`.

## 2. Standar Respons JSON
Semua endpoint mengembalikan struktur respons JSON seragam:
```json
{
  "success": true|false,
  "message": "Pesan deskriptif dalam Bahasa Indonesia",
  "data": {}|[]|null,
  "errors": {}|null
}
```
Paginasi Laravel menyertakan objek `meta` (`current_page`, `per_page`, `total`, `last_page`).

## 3. Konvensi Validasi & Form Request
- **Tidak ada validasi inline** (`$request->validate()`) di dalam controller.
- **Seluruh endpoint** yang menerima payload POST/PUT/PATCH maupun query parameters (GET filter/search/pagination) **wajib menggunakan kelas Form Request tersendiri**.
- Parameter paginasi standar: `per_page` (integer, min:1, max:100), `page` (integer, min:1).
- Parameter tanggal: format `Y-m-d`. Jika ada rentang, tanggal akhir wajib `after_or_equal:tanggal_awal`.
- Pesan kesalahan validasi diterjemahkan otomatis ke Bahasa Indonesia melalui file `lang/id/validation.php` dan atribut kustom.

## 4. Penanganan Kesalahan (Error Handling)
Terpusat di `bootstrap/app.php`:
- `401 Unauthorized`: Token kedaluwarsa atau belum login.
- `403 Forbidden`: Otorisasi peran gagal (`role` middleware atau kepemilikan data).
- `404 Not Found`: Rute atau data model tidak ditemukan.
- `405 Method Not Allowed`: Metode HTTP tidak diizinkan.
- `409 Conflict`: Bentrok status atau operasi konkuren.
- `422 Unprocessable Entity`: Validasi gagal atau stok fisik tidak mencukupi.
- `429 Too Many Requests`: Rate limit throttle tercapai.
- `500 Internal Server Error`: Kesalahan server yang tidak tertangani.

## 5. Keamanan Data & Relasi
- `loans.petugas_id` bersifat `NULLABLE` karena peminjam dapat membuat peminjaman mandiri tanpa staf pemroses.
- Semua Resource (`LoanResource`, `ReturnVerificationResource`, dsb.) dan query wajib memeriksa `null` sebelum mengakses properti relasi `petugas` (`$this->petugas?->nama`).
- Mutasi stok barang dijalankan dalam transaksi database dengan penguncian baris (`lockForUpdate()`) yang diurutkan ascending untuk mencegah deadlock dan race condition.

## 6. Deployment Docker & Render
- **Dockerfile**: Berbasis `php:8.3-cli-bookworm`, ekstensi `pdo_pgsql`, `pgsql`, `mbstring`, `bcmath`, `zip`, dan Composer v2.
- **Web Server**: `php artisan serve --host=0.0.0.0 --port="${PORT:-8000}"`.
- **Health Check**: Endpoint `/up` (Laravel bawaan) atau `/api/v1/health` (respons JSON `{"status":"ok"}`).
- **Proxy**: `$middleware->trustProxies(at: '*')` aktif di `bootstrap/app.php` untuk HTTPS di belakang Render load balancer.
- **Seeding Kontrol**: Variabel `RUN_SEED=true` di Render hanya diaktifkan sekali saat deployment perdana, lalu dikembalikan ke `false`.
