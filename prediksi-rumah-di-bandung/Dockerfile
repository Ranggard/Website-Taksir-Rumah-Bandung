# Dockerfile untuk deploy Laravel (Railway, Render, Hugging Face)
FROM php:8.3-cli

RUN apt-get update \
 && apt-get install -y --no-install-recommends git unzip \
 && rm -rf /var/lib/apt/lists/*

# Driver MySQL untuk Laravel
RUN docker-php-ext-install pdo_mysql

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction \
 && mkdir -p storage/framework/sessions storage/framework/views storage/framework/cache bootstrap/cache \
 && chmod -R 777 storage bootstrap/cache \
 && useradd -m -u 1000 user \
 && chown -R user:user /app

USER user

# Server bawaan PHP dengan 4 worker supaya halaman dan aset bisa dimuat bersamaan
ENV PHP_CLI_SERVER_WORKERS=4
EXPOSE 10000

# Saat start: buat/perbarui tabel, isi dataset jika tabel masih kosong, lalu jalankan server
CMD ["sh", "-c", "php artisan migrate --force && (php artisan properti:impor || echo 'Impor dataset dilewati (tabel sudah berisi data)') && php artisan serve --host=0.0.0.0 --port=${PORT:-10000}"]
