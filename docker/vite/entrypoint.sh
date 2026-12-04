#!/bin/sh
set -eu

cd /app
exec 9>node_modules/.aktenplan-sync.lock
flock 9
lock_hash="$(sha256sum package-lock.json | cut -d ' ' -f 1)"
installed_hash=""
if [ -f node_modules/.aktenplan-lock.sha256 ]; then
    installed_hash="$(cat node_modules/.aktenplan-lock.sha256)"
fi

if [ ! -d node_modules/.bin ] || [ "$installed_hash" != "$lock_hash" ]; then
    npm ci
    printf '%s\n' "$lock_hash" > node_modules/.aktenplan-lock.sha256
fi
flock -u 9

exec "$@"
