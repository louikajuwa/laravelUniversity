#!/bin/sh
set -e

cd /var/www/html

# Install PHP deps on first boot (vendor/ is bind-mounted from the host).
if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# Writable dirs. Certificates live in private storage (not under public/).
if [ -d storage ]; then
    mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs \
        storage/app/private/certificates bootstrap/cache
    chmod -R 777 storage bootstrap/cache 2>/dev/null || true
fi

# Question images are public by design.
mkdir -p public/uploads/questions
chmod -R 777 public/uploads 2>/dev/null || true

# Wait for the DB (up to 60s), then migrate + seed. Failures stop the container
# instead of being silently ignored.
tries=0
until php artisan db:show >/dev/null 2>&1; do
    tries=$((tries + 1))
    if [ "$tries" -ge 30 ]; then
        echo "entrypoint: database not reachable after 60s" >&2
        php artisan db:show >&2 || true
        exit 1
    fi
    sleep 2
done

php artisan migrate --force --seed

exec "$@"
