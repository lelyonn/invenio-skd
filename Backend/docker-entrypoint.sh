#!/bin/sh
set -e

echo "==> Invenio API Container Memulai..."

# Validasi keberadaan APP_KEY
if [ -z "$APP_KEY" ]; then
    echo "PERINGATAN: Variabel lingkungan APP_KEY belum diatur! Jalankan 'php artisan key:generate --show' dan isi di dashboard Render."
fi

# Cache konfigurasi dan routing untuk performa produksi optimal
echo "==> Mengoptimasi konfigurasi dan routing (cache)..."
php artisan config:cache
php artisan route:cache

# Jalankan migrasi skema database secara otomatis dan aman di produksi
echo "==> Menjalankan migrasi database (php artisan migrate --force)..."
php artisan migrate --force

# Jalankan seeder database HANYA jika variabel RUN_SEED bernilai true
if [ "$RUN_SEED" = "true" ] || [ "$RUN_SEED" = "1" ]; then
    echo "==> RUN_SEED aktif. Menjalankan seeder database (php artisan db:seed --force)..."
    php artisan db:seed --force
    echo "==> Seeding selesai. Segera matikan RUN_SEED (set ke false atau hapus) di dashboard Render."
fi

# Tentukan port dari variabel PORT Render (fallback ke 8000)
PORT="${PORT:-8000}"
echo "==> Menjalankan HTTP server pada 0.0.0.0:${PORT}..."

# Eksekusi server menggunakan php artisan serve
exec php artisan serve --host=0.0.0.0 --port="$PORT"

