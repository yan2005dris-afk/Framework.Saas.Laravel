#!/bin/sh
set -eu

script_dir=$(CDPATH= cd -- "$(dirname -- "$0")" && pwd)
out_dir=${1:-"$script_dir/../docker/mtls"}
if [ -d "$out_dir" ] && [ -n "$(find "$out_dir" -mindepth 1 -maxdepth 1 -print -quit)" ]; then
  echo "refusing to overwrite existing files in $out_dir; choose an empty output directory" >&2
  exit 1
fi
mkdir -p "$out_dir/server" "$out_dir/server-ca" "$out_dir/bff-ca" "$out_dir/client"
umask 077

openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$out_dir/server-ca/ca-key.pem"
openssl req -x509 -new -sha256 -days 30 \
  -key "$out_dir/server-ca/ca-key.pem" \
  -subj "/CN=identity-local-server-ca" \
  -out "$out_dir/server-ca/server-ca.pem"

openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$out_dir/bff-ca/ca-key.pem"
openssl req -x509 -new -sha256 -days 30 \
  -key "$out_dir/bff-ca/ca-key.pem" \
  -subj "/CN=identity-local-bff-ca" \
  -out "$out_dir/bff-ca/bff-ca.pem"

openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$out_dir/server/server-key.pem"
openssl req -new -sha256 \
  -key "$out_dir/server/server-key.pem" \
  -subj "/CN=identity.local" \
  -out "$out_dir/server/server.csr"
cat > "$out_dir/server/server-ext.cnf" <<'EOF'
subjectAltName=DNS:identity.local,DNS:localhost,IP:127.0.0.1
extendedKeyUsage=serverAuth
keyUsage=digitalSignature,keyEncipherment
EOF
openssl x509 -req -sha256 -days 30 \
  -in "$out_dir/server/server.csr" \
  -CA "$out_dir/server-ca/server-ca.pem" \
  -CAkey "$out_dir/server-ca/ca-key.pem" -CAcreateserial \
  -extfile "$out_dir/server/server-ext.cnf" \
  -out "$out_dir/server/server.pem"

openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out "$out_dir/client/client-key.pem"
openssl req -new -sha256 \
  -key "$out_dir/client/client-key.pem" \
  -subj "/CN=restaurant-web-local" \
  -out "$out_dir/client/client.csr"
cat > "$out_dir/client/client-ext.cnf" <<'EOF'
extendedKeyUsage=clientAuth
keyUsage=digitalSignature,keyEncipherment
EOF
openssl x509 -req -sha256 -days 30 \
  -in "$out_dir/client/client.csr" \
  -CA "$out_dir/bff-ca/bff-ca.pem" \
  -CAkey "$out_dir/bff-ca/ca-key.pem" -CAcreateserial \
  -extfile "$out_dir/client/client-ext.cnf" \
  -out "$out_dir/client/client.pem"

chmod 600 "$out_dir/server/server-key.pem" "$out_dir/server-ca/ca-key.pem" \
  "$out_dir/bff-ca/ca-key.pem" "$out_dir/client/client-key.pem"
printf 'Local mTLS certificates created in %s\n' "$out_dir"
