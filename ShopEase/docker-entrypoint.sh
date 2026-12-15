#!/usr/bin/env bash
set -euo pipefail

# Konfigurasi port Apache dinamis untuk Railway / Render / Koyeb / Fly.io
LISTEN_PORT="${PORT:-8080}"
sed -ri "s/Listen [0-9]+/Listen ${LISTEN_PORT}/g" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:([0-9]+)>/<VirtualHost *:${LISTEN_PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Pastikan direktori writable & upload tersedia
mkdir -p /var/www/html/writable/cache \
         /var/www/html/writable/logs \
         /var/www/html/writable/session \
         /var/www/html/writable/uploads/payments \
         /var/www/html/public/uploads/products

# Jalankan migrasi otomatis saat DATABASE_URL atau konfigurasi DB tersedia
if [[ "${SHOPEASE_AUTO_MIGRATE:-true}" == "true" ]]; then
    echo "[ShopEase] Running database migrations..."
    php spark migrate --force || echo "[ShopEase] Migration warning: verify DB connection." >&2
fi

# Opsional: seed data katalog & akun demo sekali saat pertama kali deploy
if [[ "${SHOPEASE_AUTO_SEED:-false}" == "true" ]]; then
    echo "[ShopEase] Running initial database seeder..."
    php spark db:seed DatabaseSeeder || echo "[ShopEase] Seeder skipped or already populated." >&2
fi

# Pastikan kepemilikan seluruh file writable/logs/cache oleh www-data SETELAH spark selesai
chown -R www-data:www-data /var/www/html/writable /var/www/html/public/uploads
chmod -R 775 /var/www/html/writable /var/www/html/public/uploads

exec "$@"
