#!/bin/sh
#
# Titik masuk kontainer backend.
#
# Dipakai bersama oleh kontainer aplikasi dan pekerja antrean. Keduanya perlu
# menunggu basis data, tetapi hanya satu yang boleh menjalankan migrasi. Kalau
# keduanya bermigrasi bersamaan, keduanya berebut tabel yang sama dan salah
# satunya pasti gagal. Pembagian tugas itu ditentukan CONTAINER_ROLE.

set -e

cd /var/www/html

CONTAINER_ROLE="${CONTAINER_ROLE:-app}"

if [ ! -f .env ]; then
    echo "[entrypoint] .env belum ada, disalin dari .env.example"
    cp .env.example .env
fi

# Kunci aplikasi dipakai untuk mengenkripsi sesi dan muatan lain.
#
# Bila dijalankan lewat docker compose, kuncinya sudah disuntikkan sebagai
# variabel lingkungan dan nilai itulah yang dipakai Laravel; membangkitkan
# kunci baru di sini justru berbahaya, sebab kontainer aplikasi dan pekerja
# antrean akan memegang kunci yang berbeda dan tidak dapat saling membaca
# muatan terenkripsi satu sama lain.
#
# Pembangkitan di bawah hanya cadangan untuk penjalanan di luar compose,
# misalnya saat citra ini dijalankan sendirian dengan `docker run`.
if [ -n "${APP_KEY:-}" ]; then
    echo "[entrypoint] APP_KEY diambil dari lingkungan"
elif ! grep -q '^APP_KEY=base64:' .env; then
    echo "[entrypoint] APP_KEY belum ada di lingkungan maupun .env, membuat kunci sementara"
    php artisan key:generate --force --no-interaction
fi

case "$CONTAINER_ROLE" in
    app)
        echo "[entrypoint] menunggu PostgreSQL"
        php docker/wait-for-db.php 90

        echo "[entrypoint] menjalankan migrasi"
        php artisan migrate --force --no-interaction

        # Seeder bawaan bersifat idempoten (firstOrCreate), jadi aman dijalankan
        # setiap kali kontainer dinyalakan. Yang dihasilkan hanyalah peran, hak
        # akses, tiga akun demo, dan daftar jenis dokumen.
        echo "[entrypoint] menanam data awal"
        php artisan db:seed --force --no-interaction

        echo "[entrypoint] menyiapkan cache konfigurasi dan rute"
        php artisan config:cache --no-interaction
        php artisan route:cache --no-interaction
        ;;

    queue)
        # Pekerja antrean mengambil pekerjaan dari Redis, tetapi memprosesnya
        # tetap menyentuh basis data. Kehadiran tabel application_logs dipakai
        # sebagai penanda bahwa kontainer aplikasi sudah selesai bermigrasi,
        # karena tabel itu termasuk yang dibuat paling akhir.
        echo "[entrypoint] menunggu migrasi dari kontainer aplikasi"
        php docker/wait-for-db.php 180 application_logs
        ;;

    *)
        echo "[entrypoint] CONTAINER_ROLE tidak dikenal: ${CONTAINER_ROLE}" >&2
        exit 1
        ;;
esac

echo "[entrypoint] siap, menjalankan: $*"

exec "$@"
