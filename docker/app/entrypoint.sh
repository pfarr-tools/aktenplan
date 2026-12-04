#!/bin/sh
set -eu

cd /var/www/html
mkdir -p storage/framework/cache/data storage/framework/sessions \
    storage/framework/views storage/logs bootstrap/cache

exec 9>vendor/.composer-sync.lock
flock 9
lock_hash="$(sha256sum composer.lock | cut -d ' ' -f 1)"
installed_hash=""
if [ -f vendor/.composer-lock.sha256 ]; then
    installed_hash="$(cat vendor/.composer-lock.sha256)"
fi

if [ ! -f vendor/autoload.php ] || [ "$installed_hash" != "$lock_hash" ]; then
    composer install --no-interaction --prefer-dist --no-scripts --no-progress
    printf '%s\n' "$lock_hash" > vendor/.composer-lock.sha256
fi
flock -u 9

exec "$@"
