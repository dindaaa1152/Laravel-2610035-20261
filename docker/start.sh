#!/bin/sh
set -e

# Render memberikan port lewat variabel PORT (default 10000)
PORT="${PORT:-10000}"
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html

# Tautan storage agar foto profil bisa dibuka lewat /storage/profiles/...
php artisan storage:link || true

# Jalankan migrasi tabel ke database (Neon/Postgres)
php artisan migrate --force

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground