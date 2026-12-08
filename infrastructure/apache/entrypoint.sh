#!/bin/sh
set -e

# Bind Apache to Railway's dynamic $PORT (defaults to 80 locally)
PORT="${PORT:-80}"
sed -ri "s/^Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure only mpm_prefork is enabled at runtime (required by mod_php)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*

# Ensure mounted shared storage directories are writable by Apache (www-data)
mkdir -p storage/app/private storage/app/public storage/logs storage/framework/cache storage/framework/sessions storage/framework/views
chown -R www-data:www-data storage bootstrap/cache

# Cache Laravel config, routes, events, and views for performance.
# Run each command independently so a single failure does not abort the
# entrypoint and prevent Apache from starting (which would cause the Railway
# healthcheck at /api/ping to fail with "service unavailable").
php artisan config:cache  || echo "[entrypoint] WARNING: config:cache failed – continuing without cache"
php artisan route:cache   || echo "[entrypoint] WARNING: route:cache failed – continuing without cache"
php artisan event:cache   || echo "[entrypoint] WARNING: event:cache failed – continuing without cache"
php artisan view:cache    || echo "[entrypoint] WARNING: view:cache failed – continuing without cache"

exec apache2-foreground
