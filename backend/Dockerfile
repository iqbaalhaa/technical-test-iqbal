# Citra PHP-FPM untuk REST API Laravel.
#
# Dibangun bertahap: dependensi Composer dipasang lebih dulu di lapisan
# tersendiri, sehingga perubahan kode aplikasi tidak memaksa pemasangan ulang
# seluruh paket setiap kali citra dibangun.

FROM php:8.2-fpm-alpine AS base

# Pustaka runtime dipisahkan dari pustaka pengembangan. Yang kedua dihapus lagi
# setelah ekstensi selesai dikompilasi agar citra akhirnya tetap ramping.
RUN apk add --no-cache \
        freetype \
        icu-libs \
        libjpeg-turbo \
        libpng \
        libzip \
        postgresql-libs \
    && apk add --no-cache --virtual .build-deps \
        $PHPIZE_DEPS \
        freetype-dev \
        icu-dev \
        libjpeg-turbo-dev \
        libpng-dev \
        libzip-dev \
        postgresql-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        bcmath \
        gd \
        intl \
        opcache \
        pcntl \
        pdo_pgsql \
        zip \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del .build-deps \
    && rm -rf /tmp/pear

# Keterangan tiap ekstensi:
#   pdo_pgsql  koneksi PostgreSQL
#   redis      driver cache dan antrean saat berjalan di Docker
#   zip, gd    dibutuhkan PhpSpreadsheet (ekspor Excel) dan dompdf (cetak PDF)
#   pcntl      agar queue:work dapat berhenti dengan rapi saat kontainer dimatikan
#   opcache    menyimpan bytecode agar permintaan berikutnya tidak mengurai ulang
#   bcmath     perhitungan angka presisi tetap
#   intl       pemformatan sesuai lokal

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY docker/php.ini /usr/local/etc/php/conf.d/99-aplikasi.ini

WORKDIR /var/www/html

# Lapisan dependensi. Skrip Composer dilewati karena artisan belum tersalin.
COPY composer.json composer.lock ./
RUN composer install \
        --no-dev \
        --no-scripts \
        --no-autoloader \
        --no-interaction \
        --prefer-dist

COPY . .

RUN composer dump-autoload --optimize --no-dev \
    && mkdir -p \
        storage/app/private \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod +x docker/entrypoint.sh

ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["php-fpm"]
