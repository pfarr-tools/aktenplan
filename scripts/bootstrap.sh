#!/usr/bin/env bash
set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

if [[ ! -f .env ]]; then
  cp .env.dist .env
  echo "Created .env from .env.dist. Review its settings before using the app."
fi

export AKTENPLAN_UID="${AKTENPLAN_UID:-$(id -u)}"
export AKTENPLAN_GID="${AKTENPLAN_GID:-$(id -g)}"

compose() { docker compose -f "$ROOT/compose.yaml" "$@"; }
env_value() {
  local name="$1" fallback="$2" value
  value="$(grep -E "^${name}=" .env | cut -d= -f2- || true)"
  printf '%s' "${value:-$fallback}"
}

compose build
compose up -d mariadb

app_key="$(grep -E '^APP_KEY=' .env | cut -d= -f2- || true)"
if [[ -z "$app_key" ]]; then
  compose run --rm --no-deps app php artisan key:generate --force
fi

compose up -d
compose exec -T app php artisan migrate --force

printf '\nAktenplan is ready:\n  Web:      http://localhost:%s\n  Mailpit:  http://localhost:%s\n  Vite HMR: http://localhost:%s\n\nRun ./aktenplan help for available commands.\n' \
  "$(env_value APP_PORT 8080)" "$(env_value FORWARD_MAILPIT_PORT 8025)" "$(env_value VITE_PORT 5173)"
