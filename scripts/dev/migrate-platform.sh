#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"
[[ -d .env.platform ]] || { printf 'migrate-platform: run scripts/dev/up-platform.sh once first.\n' >&2; exit 1; }
for file in identity restaurant-profile catalog inventory ordering; do
    [[ -f ".env.platform/$file.env" ]] || { printf 'migrate-platform: missing .env.platform/%s.env; run bootstrap.\n' "$file" >&2; exit 1; }
done
for service in app identity-app restaurant-profile-app catalog-app inventory-app ordering-app; do
    printf 'Migrating %s...\n' "$service"
    docker compose -f "$ROOT_DIR/docker-compose.yml" exec -T "$service" php artisan migrate --force
done
printf 'All platform migrations completed.\n'
