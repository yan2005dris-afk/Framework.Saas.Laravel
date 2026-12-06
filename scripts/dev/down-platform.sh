#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="${PLATFORM_ENV_FILE:-$ROOT_DIR/.env.platform}"
CERT_DIR="${IDENTITY_MTLS_KEYS_DIR:-$ROOT_DIR/src/services/identity/docker/mtls}"

[[ -f "$ENV_FILE" ]] || {
    printf 'down-platform: .env.platform is missing; nothing to stop through this launcher.\n' >&2
    exit 1
}
chmod 600 "$ENV_FILE"

read_secret() {
    local name="$1"
    local value

    value="$(sed -n "s/^${name}=//p" "$ENV_FILE" | tail -n 1)"
    [[ -n "$value" && "$value" =~ ^[A-Za-z0-9+/=:]+$ ]] || {
        printf 'down-platform: missing or invalid %s in .env.platform.\n' "$name" >&2
        exit 1
    }
    printf '%s' "$value"
}

stop_service() {
    local project="$1"
    local directory="$2"
    local secret_prefix="$3"
    local app_key db_password

    app_key="$(read_secret "${secret_prefix}_APP_KEY")"
    db_password="$(read_secret "${secret_prefix}_DB_PASSWORD")"
    printf 'Stopping %s (keeping its database volume)...\n' "$project"
    APP_KEY="$app_key" DB_PASSWORD="$db_password" IDENTITY_MTLS_KEYS_DIR="$CERT_DIR" \
        docker compose -p "$project" -f "$ROOT_DIR/src/services/$directory/compose.yml" down
}

stop_service ordering ordering ORDERING
stop_service inventory inventory INVENTORY
stop_service catalog catalog CATALOG
stop_service restaurant-profile restaurant-profile RESTAURANT_PROFILE
stop_service identity identity IDENTITY
docker compose -p kafka -f "$ROOT_DIR/infra/kafka/compose.yml" down
docker compose -f "$ROOT_DIR/docker-compose.yml" down
