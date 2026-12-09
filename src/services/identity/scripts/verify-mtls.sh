#!/bin/sh
set -eu

service_dir=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
cert_dir=$(mktemp -d "${TMPDIR:-/tmp}/identity-mtls.XXXXXX")
project="identity-mtls-check-$$"
network="identity-mtls-check-$$"
port=${MTLS_TEST_PORT:-18443}
db_password=$(openssl rand -hex 24)
app_key="base64:$(openssl rand -base64 32 | tr -d '\n')"
cleanup() {
  docker compose -p "$project" -f "$service_dir/compose.yml" down -v --remove-orphans >/dev/null 2>&1 || true
  docker network rm "$network" >/dev/null 2>&1 || true
  rm -rf "$cert_dir"
}
trap cleanup EXIT HUP INT TERM

"$service_dir/scripts/generate-dev-mtls-certs.sh" "$cert_dir"
docker network create "$network" >/dev/null
export APP_KEY="$app_key" DB_PASSWORD="$db_password"
export HTTPS_PORT="$port" IDENTITY_MTLS_KEYS_DIR="$cert_dir"
export MICROSERVICES_NETWORK="$network"

docker compose -p "$project" -f "$service_dir/compose.yml" up -d --build --wait

app_container=$(docker compose -p "$project" -f "$service_dir/compose.yml" ps -q app)
web_container=$(docker compose -p "$project" -f "$service_dir/compose.yml" ps -q web)
app_networks=$(docker inspect -f '{{range $name, $config := .NetworkSettings.Networks}}{{$name}} {{end}}' "$app_container")
web_networks=$(docker inspect -f '{{range $name, $config := .NetworkSettings.Networks}}{{$name}} {{end}}' "$web_container")
case " $app_networks " in
  *" $network "*) echo 'PHP-FPM must not join the shared microservices network' >&2; exit 1 ;;
esac
case " $web_networks " in
  *" $network "*) ;;
  *) echo 'Nginx ingress must join the shared microservices network' >&2; exit 1 ;;
esac

code=$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' \
  --resolve "identity.local:$port:127.0.0.1" \
  --cacert "$cert_dir/server-ca/server-ca.pem" \
  --cert "$cert_dir/client/client.pem" --key "$cert_dir/client/client-key.pem" \
  "https://identity.local:$port/api/v1/health")
[ "$code" = 200 ] || { echo "trusted client expected HTTP 200; got $code" >&2; exit 1; }

code=$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' \
  --resolve "identity.local:$port:127.0.0.1" \
  --cacert "$cert_dir/server-ca/server-ca.pem" \
  --header 'X-Client-Cert: trusted' \
  "https://identity.local:$port/api/v1/health")
[ "$code" = 403 ] || { echo "client without certificate expected HTTP 403; got $code" >&2; exit 1; }

openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$cert_dir/untrusted-key.pem"
openssl req -new -x509 -sha256 -days 1 -key "$cert_dir/untrusted-key.pem" \
  -subj "/CN=untrusted-workload" -out "$cert_dir/untrusted.pem"
if code=$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' \
  --resolve "identity.local:$port:127.0.0.1" \
  --cacert "$cert_dir/server-ca/server-ca.pem" \
  --cert "$cert_dir/untrusted.pem" --key "$cert_dir/untrusted-key.pem" \
  "https://identity.local:$port/api/v1/health"); then
  case "$code" in
    400|403) ;;
    *) echo "untrusted client expected HTTP 400/403; got $code" >&2; exit 1 ;;
  esac
fi

openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$cert_dir/expired-key.pem"
openssl req -new -sha256 -key "$cert_dir/expired-key.pem" \
  -subj "/CN=expired-workload" -out "$cert_dir/expired.csr"
mkdir -p "$cert_dir/bff-ca/newcerts"
: > "$cert_dir/bff-ca/index.txt"
printf '1000\n' > "$cert_dir/bff-ca/serial"
cat > "$cert_dir/bff-ca/openssl.cnf" <<EOF
[ ca ]
default_ca = workload_ca
[ workload_ca ]
database = $cert_dir/bff-ca/index.txt
new_certs_dir = $cert_dir/bff-ca/newcerts
certificate = $cert_dir/bff-ca/bff-ca.pem
private_key = $cert_dir/bff-ca/ca-key.pem
serial = $cert_dir/bff-ca/serial
default_md = sha256
policy = workload_policy
x509_extensions = client_auth
[ workload_policy ]
commonName = supplied
[ client_auth ]
basicConstraints = CA:FALSE
keyUsage = digitalSignature
extendedKeyUsage = clientAuth
EOF
openssl ca -batch -config "$cert_dir/bff-ca/openssl.cnf" \
  -startdate 200101000000Z -enddate 200102000000Z \
  -in "$cert_dir/expired.csr" -out "$cert_dir/expired.pem"
if code=$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' \
  --resolve "identity.local:$port:127.0.0.1" \
  --cacert "$cert_dir/server-ca/server-ca.pem" \
  --cert "$cert_dir/expired.pem" --key "$cert_dir/expired-key.pem" \
  "https://identity.local:$port/api/v1/health"); then
  case "$code" in
    400|403) ;;
    *) echo "expired client expected HTTP 400/403; got $code" >&2; exit 1 ;;
  esac
fi

code=$(curl --silent --show-error --output /dev/null --write-out '%{http_code}' \
  --resolve "identity.local:$port:127.0.0.1" \
  --cacert "$cert_dir/server-ca/server-ca.pem" \
  "https://identity.local:$port/up")
[ "$code" = 204 ] || { echo "loopback health probe expected HTTP 204; got $code" >&2; exit 1; }

echo 'mTLS verification passed: trusted workload accepted, absent/untrusted/expired workload rejected, loopback probe available.'
