#!/usr/bin/env bash
set -Eeuo pipefail
ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
CERT_DIR="${IDENTITY_MTLS_KEYS_DIR:-$ROOT_DIR/src/services/identity/docker/mtls}"
command -v curl >/dev/null || { printf 'check-platform: curl is required.\n' >&2; exit 1; }
check_http() {
    local label="$1" url="$2"; shift 2
    curl --fail --silent --show-error --output /dev/null "$@" "$url"
    printf 'healthy: %s\n' "$label"
}
check_http 'Laravel app' http://localhost:8000/up
docker compose -f "$ROOT_DIR/docker-compose.yml" exec -T kafka /opt/kafka/bin/kafka-broker-api-versions.sh --bootstrap-server localhost:29092 >/dev/null
printf 'healthy: Kafka\n'
check_http 'Identity (mTLS)' https://identity.local:8443/api/v1/health --resolve identity.local:8443:127.0.0.1 --cacert "$CERT_DIR/server-ca/server-ca.pem" --cert "$CERT_DIR/client/client.pem" --key "$CERT_DIR/client/client-key.pem"
check_http 'Restaurant Profile' http://localhost:8081/api/v1/health
check_http 'Catalog' http://localhost:8082/api/v1/health
check_http 'Inventory' http://localhost:8084/api/v1/health
check_http 'Ordering' http://localhost:8085/api/v1/health
