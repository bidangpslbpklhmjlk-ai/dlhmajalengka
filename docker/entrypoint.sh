#!/bin/sh
set -e

cd /app

# Pastikan direktori runtime Laravel bisa ditulis.
mkdir -p bootstrap/cache \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs

DB_CONNECTION_EFFECTIVE="${DB_CONNECTION:-sqlite}"
SESSION_DRIVER_EFFECTIVE="${SESSION_DRIVER:-database}"

# Deteksi konfigurasi produksi yang tidak lengkap: session database membutuhkan
# koneksi DB nyata. Default sqlite di container Vercel akan gagal karena file
# database tidak disiapkan.
if [ "${APP_ENV:-production}" = "production" ] \
    && [ "$SESSION_DRIVER_EFFECTIVE" = "database" ] \
    && [ "$DB_CONNECTION_EFFECTIVE" = "sqlite" ] \
    && [ -z "${DB_DATABASE:-}" ]; then
    echo "[entrypoint] ERROR: SESSION_DRIVER=database tetapi DB_CONNECTION=sqlite/default."
    echo "[entrypoint] Set env produksi: DB_CONNECTION, DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME, DB_PASSWORD (dan DB_SSLMODE bila perlu)."
    echo "[entrypoint] Lihat .env.example.production untuk template."
    exit 1
fi

# Peringatkan konfigurasi URL yang belum lengkap agar redirect/aset tidak salah.
if [ -z "${APP_URL:-}" ]; then
    echo "[entrypoint] WARNING: APP_URL belum diset; redirect dan URL aset bisa salah."
fi

# Jalankan migrasi hanya jika koneksi DB dikonfigurasi (bukan sqlite default kosong).
if [ "$DB_CONNECTION_EFFECTIVE" != "sqlite" ] || [ -n "${DB_DATABASE:-}" ]; then
    php artisan migrate --force --no-interaction || echo "[entrypoint] migrate gagal, lanjut start server..."
fi

# Cache config/route/view hanya jika APP_KEY tersedia, agar tidak membeku
# konfigurasi produksi yang belum lengkap.
if [ -n "${APP_KEY:-}" ]; then
    php artisan config:cache --no-interaction || true
    php artisan route:cache --no-interaction || true
    php artisan view:cache --no-interaction || true
else
    echo "[entrypoint] APP_KEY belum diset; lewati config/route/view cache."
fi

exec frankenphp run --config /etc/frankenphp/Caddyfile
