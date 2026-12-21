#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
ENV_DIR="${PLATFORM_ENV_DIR:-$ROOT_DIR/.env.platform}"
CERT_DIR="${IDENTITY_MTLS_KEYS_DIR:-$ROOT_DIR/src/services/identity/docker/mtls}"
fail() { printf 'up-platform: %s\n' "$*" >&2; exit 1; }
command -v docker >/dev/null || fail 'Docker is required.'
command -v openssl >/dev/null || fail 'OpenSSL is required.'
docker compose version >/dev/null 2>&1 || fail 'Docker Compose v2 is required.'
docker info >/dev/null 2>&1 || fail 'The Docker daemon is not reachable.'
# docker-compose.yml interpola credenciales desde el .env raíz (no versionado).
if [[ ! -f "$ROOT_DIR/.env" ]]; then
    (umask 077; printf 'DB_PASSWORD=%s\nREDIS_PASSWORD=%s\n' "$(openssl rand -hex 32)" "$(openssl rand -hex 32)" > "$ROOT_DIR/.env")
fi

if [[ -e "$ENV_DIR" && ! -d "$ENV_DIR" ]]; then fail "$ENV_DIR exists and is not a directory."; fi
mkdir -p "$ENV_DIR"; chmod 700 "$ENV_DIR"
for service in identity restaurant-profile catalog inventory ordering; do
    env_file="$ENV_DIR/$service.env"
    if [[ ! -f "$env_file" ]]; then
        umask 077
        { printf 'APP_KEY=base64:%s\n' "$(openssl rand -base64 32 | tr -d '\n')"; printf 'DB_PASSWORD=%s\n' "$(openssl rand -hex 32)"; } > "$env_file"
    fi
    chmod 600 "$env_file"
    grep -Eq '^APP_KEY=base64:.+' "$env_file" || fail "Invalid or missing APP_KEY in $env_file."
    db_password="$(sed -n 's/^DB_PASSWORD=//p' "$env_file" | tail -n 1)"
    [[ ${#db_password} -ge 32 && "$db_password" != *[!0123456789abcdefABCDEF]* ]] || fail "Invalid or missing DB_PASSWORD in $env_file."
done
certificates=(server-ca/server-ca.pem bff-ca/bff-ca.pem server/server.pem server/server-key.pem client/client.pem client/client-key.pem)
ready=true
for cert in "${certificates[@]}"; do [[ -f "$CERT_DIR/$cert" ]] || ready=false; done
if [[ "$ready" != true ]]; then
    if [[ -d "$CERT_DIR" ]] && find "$CERT_DIR" -mindepth 1 -maxdepth 1 -print -quit | grep -q .; then fail 'Identity mTLS directory is partially populated; inspect it before generating certificates.'; fi
    "$ROOT_DIR/src/services/identity/scripts/generate-dev-mtls-certs.sh" "$CERT_DIR"
fi
docker network inspect microservices >/dev/null 2>&1 || docker network create microservices >/dev/null
printf 'Bootstrapping and starting all Compose services...\n'
cd "$ROOT_DIR"
docker compose -f "$ROOT_DIR/docker-compose.yml" up --build --detach --wait
printf 'Stack is up. From now on, `dc up --build -d` starts the complete stack.\n'
