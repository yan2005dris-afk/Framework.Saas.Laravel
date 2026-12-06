#!/usr/bin/env bash
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_FILE="${PLATFORM_ENV_FILE:-$ROOT_DIR/.env.platform}"
CERT_DIR="${IDENTITY_MTLS_KEYS_DIR:-$ROOT_DIR/src/services/identity/docker/mtls}"

die() {
    printf 'up-platform: %s\n' "$*" >&2
    exit 1
}

command -v docker >/dev/null || die 'Docker is required.'
command -v openssl >/dev/null || die 'OpenSSL is required.'
docker compose version >/dev/null 2>&1 || die 'Docker Compose v2 is required.'
docker info >/dev/null 2>&1 || die 'The Docker daemon is not reachable.'

if [[ ! -f "$ENV_FILE" ]]; then
    umask 077
    {
        for service in IDENTITY RESTAURANT_PROFILE CATALOG INVENTORY ORDERING; do
            printf '%s_APP_KEY=base64:%s\n' "$service" "$(openssl rand -base64 32 | tr -d '\n')"
            printf '%s_DB_PASSWORD=%s\n' "$service" "$(openssl rand -hex 32)"
        done
    } > "$ENV_FILE"
    chmod 600 "$ENV_FILE"
    printf 'Created private development credentials in .env.platform.\n'
else
    chmod 600 "$ENV_FILE"
fi

read_secret() {
    local name="$1"
    local value

    value="$(sed -n "s/^${name}=//p" "$ENV_FILE" | tail -n 1)"
    [[ -n "$value" ]] || die "Missing $name in .env.platform."
    [[ "$value" =~ ^[A-Za-z0-9+/=:]+$ ]] || die "Invalid characters in $name in .env.platform."
    printf '%s' "$value"
}

for service in IDENTITY RESTAURANT_PROFILE CATALOG INVENTORY ORDERING; do
    app_key="$(read_secret "${service}_APP_KEY")"
    db_password="$(read_secret "${service}_DB_PASSWORD")"
    [[ "$app_key" == base64:* ]] || die "${service}_APP_KEY must use Laravel's base64 key format."
    [[ "$db_password" =~ ^[a-fA-F0-9]{32,}$ ]] || die "${service}_DB_PASSWORD must be at least 32 hexadecimal characters."
done

certificate_files=(
    "$CERT_DIR/server-ca/server-ca.pem"
    "$CERT_DIR/bff-ca/bff-ca.pem"
    "$CERT_DIR/server/server.pem"
    "$CERT_DIR/server/server-key.pem"
    "$CERT_DIR/client/client.pem"
    "$CERT_DIR/client/client-key.pem"
)

certificates_ready=true
for file in "${certificate_files[@]}"; do
    [[ -f "$file" ]] || certificates_ready=false
done

if [[ "$certificates_ready" != true ]]; then
    if [[ -d "$CERT_DIR" ]] && find "$CERT_DIR" -mindepth 1 -maxdepth 1 -print -quit | grep -q .; then
        die 'Identity mTLS directory is partially populated; inspect it before generating or replacing certificates.'
    fi
    "$ROOT_DIR/src/services/identity/scripts/generate-dev-mtls-certs.sh" "$CERT_DIR"
fi

if ! docker network inspect microservices >/dev/null 2>&1; then
    docker network create microservices >/dev/null
fi

printf 'Starting Laravel web, Vite and its PostgreSQL database...\n'
docker compose -f "$ROOT_DIR/docker-compose.yml" up --build --detach --wait

printf 'Starting Kafka...\n'
docker compose -p kafka -f "$ROOT_DIR/infra/kafka/compose.yml" up --build --detach --wait

start_service() {
    local project="$1"
    local directory="$2"
    local secret_prefix="$3"
    local app_key db_password

    app_key="$(read_secret "${secret_prefix}_APP_KEY")"
    db_password="$(read_secret "${secret_prefix}_DB_PASSWORD")"
    printf 'Starting %s...\n' "$project"
    APP_KEY="$app_key" DB_PASSWORD="$db_password" IDENTITY_MTLS_KEYS_DIR="$CERT_DIR" \
        docker compose -p "$project" -f "$ROOT_DIR/src/services/$directory/compose.yml" \
            up --build --detach --wait
}

start_service identity identity IDENTITY
start_service restaurant-profile restaurant-profile RESTAURANT_PROFILE
start_service catalog catalog CATALOG
start_service inventory inventory INVENTORY
start_service ordering ordering ORDERING

printf 'Platform stack is up. Apply migrations using each service README before using its APIs.\n'
