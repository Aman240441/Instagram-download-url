#!/bin/sh
set -e

cd /var/www/app

# Replace port placeholder (Hugging Face Spaces uses 7860, Render/Koyeb use $PORT)
PORT="${PORT:-7860}"
sed "s/__PORT__/${PORT}/g" /etc/nginx/sites-available/default.template > /etc/nginx/sites-available/default

# Ensure .env exists when no environment variables override it
if [ ! -f .env ]; then
    cp .env.example .env
fi

# Generate APP_KEY if not provided via environment or .env
if [ -z "${APP_KEY:-}" ] && ! grep -qE '^APP_KEY=base64:.+' .env; then
    php artisan key:generate --force --no-interaction
fi

# Warm Laravel caches for production
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run Laravel scheduler every 60s in background for temp file cleanup
(
    while true; do
        sleep 60
        php /var/www/app/artisan schedule:run >/dev/null 2>&1 || true
    done
) &

# Start PHP-FPM in background and Nginx in foreground
php-fpm -D
exec nginx -g "daemon off;"
