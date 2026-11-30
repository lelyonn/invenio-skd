# Gunakan image resmi PHP 8.4 CLI berbasis Debian Bookworm (karena Symfony 8 membutuhkan PHP >= 8.4)
FROM php:8.4-cli-bookworm

# Konfigurasi environment untuk instalasi non-interaktif
ENV DEBIAN_FRONTEND=noninteractive \
    COMPOSER_ALLOW_SUPERUSER=1

# Install dependency sistem dan library PostgreSQL yang dibutuhkan
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    curl \
    unzip \
    libpq-dev \
    libzip-dev \
    libonig-dev \
    ca-certificates \
    && docker-php-ext-install -j$(nproc) \
        pdo_pgsql \
        pgsql \
        mbstring \
        bcmath \
        zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

# Pasang Composer versi 2 resmi
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Tentukan direktori kerja aplikasi
WORKDIR /var/www/html

# Salin seluruh kode aplikasi (file sensitif diabaikan oleh .dockerignore)
COPY . .

# Install dependencies produksi PHP dengan autoloader teroptimasi
RUN composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist --no-scripts

# Konfigurasi hak akses direktori storage dan cache agar dapat ditulis oleh proses PHP
RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache \
    && chmod +x /var/www/html/docker-entrypoint.sh \
    && cp /var/www/html/docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh

# Port default Render akan diinjeksikan lewat variabel lingkungan $PORT
EXPOSE 8000

# Eksekusi entrypoint saat container mulai
ENTRYPOINT ["docker-entrypoint.sh"]

