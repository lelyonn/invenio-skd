# Invenio Frontend (Vue 3 + Bootstrap 5)

Aplikasi antarmuka pengguna untuk **Sistem Informasi Manajemen Inventaris & Sirkulasi (Invenio)**.

Dibuat khusus untuk memenuhi rubrik **Studi Kasus Proyek Akhir (Manajemen Proyek - Tim 5)** dengan mengikuti konvensi koding praktikum perkuliahan.

---

## 🛠️ Stack Teknologi
- **Framework**: Vue 3 (`<script setup>` Composition API)
- **Styling**: Bootstrap 5.3 + Bootstrap Icons
- **Font**: Plus Jakarta Sans (Google Fonts)
- **Routing**: Vue Router 4 (dengan proteksi Role: Admin, Petugas, Peminjam)
- **HTTP Client**: Axios (terkoneksi otomatis dengan token Laravel Sanctum)
- **Build Tool**: Vite

---

## 🚀 Cara Menjalankan Aplikasi

### 1. Jalankan Backend (Laravel API)
Buka terminal pertama di folder `Backend`:
```bash
cd Backend
php artisan serve
```
> Backend akan berjalan di `http://127.0.0.1:8000` (Endpoint API: `http://127.0.0.1:8000/api/v1`).

### 2. Jalankan Frontend (Vue)
Buka terminal kedua di folder `Frontend`:
```bash
cd Frontend
npm run dev
```
> Frontend akan berjalan di `http://localhost:5173`. Buka alamat tersebut di browser Anda.

---

## 🔑 Akun Uji Coba Cepat (Test Credentials)

| Peran | Kredensial Login | Kata Sandi | Akses Menu |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@invenio.test` (Tab Staf) | `password` | Semua menu (Dashboard, Katalog, Sirkulasi, Kategori, Laporan, Ekspor CSV) |
| **Petugas** | `petugas@invenio.test` (Tab Staf) | `password` | Dashboard, Katalog (Tambah/Edit/Hapus), Sirkulasi (Verifikasi Kembali), Kategori, Laporan |
| **Peminjam** | NIM `2201101024` (Tab Mahasiswa) | `password` | Dashboard, Katalog Barang, Ajukan Peminjaman, Riwayat Peminjaman Pribadi |

> *Tips:* Di halaman login sudah disediakan tombol **Quick Fill** untuk langsung mengisi kredensial saat demo pengujian/presentasi.
