# Identity service foundation

Independent Laravel 13/PHP 8.4 service with its own PostgreSQL database and private DB network. This foundation stores tenant-bound principal records and scopes that match `src/contracts/schemas/v1/principal-context.schema.json`. Tenant UUIDs are opaque references supplied only by trusted service context; there is no foreign key or query into Profile's database.

## Local run

Create the shared `microservices` Docker network if it does not already exist, generate disposable development certificates, then set local secrets and start the service:

```sh
docker network create microservices 2>/dev/null || true
src/services/identity/scripts/generate-dev-mtls-certs.sh
export APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"
export DB_PASSWORD="choose-a-local-password"
docker compose -p identity -f src/services/identity/compose.yml up -d --build --wait
docker compose -p identity -f src/services/identity/compose.yml exec -T app php artisan migrate --force
curl --fail --resolve identity.local:8443:127.0.0.1 \
  --cacert src/services/identity/docker/mtls/server-ca/server-ca.pem \
  --cert src/services/identity/docker/mtls/client/client.pem \
  --key src/services/identity/docker/mtls/client/client-key.pem \
  https://identity.local:8443/api/v1/health
```

All application routes require a trusted client certificate; Nginx rejects missing, expired, invalid, or untrusted client certificates before forwarding the request to PHP. Sending `X-Client-Cert` or another forwarded identity header does not authenticate a caller. The `/up` probe returns only HTTP 204 and is reachable only from Nginx's container loopback. PostgreSQL has no published host port. Use a distinct secret per environment; `identity_pg_data` belongs only to this service.

The generated files are disposable local credentials under the service's ignored `docker/mtls/` directory. Do not reuse them in shared or production environments. In deployed environments, mount `server/server.pem`, `server/server-key.pem`, and `bff-ca/bff-ca.pem` from the deployment secret manager at the paths expected by Compose. This CA is dedicated to the BFF workloads authorized to invoke Identity; do not share it with unrelated services or workloads. The BFF must present a client-auth certificate signed by this CA and validate the Identity server certificate against its trusted server CA. Never put private keys in the image or repository.

### Certificate rotation

Use a CA dedicated to authorized BFF client certificates and a separate server CA. To rotate the client CA without downtime, first mount a trust bundle containing both old and new BFF CA certificates, then reload or recreate Nginx so it loads the bundle. Issue and deploy the BFF's new client certificate, confirm requests succeed, and only then remove the old CA from the bundle and reload/recreate Nginx again. Rotate the Identity server certificate/key as a pair, keep the BFF's server trust roots current, and reload/recreate Nginx and the BFF after their respective files change. Verify health and a valid mTLS request after each rollout. Bound certificate validity, alert ahead of expiry, and keep private keys read-only. The development generator creates one local client and server certificate; it is not a production issuer.

### mTLS smoke check

Run `src/services/identity/scripts/verify-mtls.sh` to create disposable certificates, start an isolated Compose stack and network, and verify that a trusted client reaches `/api/v1/health`, callers without a certificate (including one spoofing `X-Client-Cert`), with an untrusted certificate, or with an expired certificate are rejected, and the loopback health probe remains available. The script removes only its uniquely named test stack, network and temporary certificate directory when it exits.

## Token key configuration

Access tokens use RS256 with a private RSA key of at least 2048 bits. Compose mounts `${IDENTITY_JWT_KEYS_DIR:-./docker/jwt-keys}` read-only at `/run/secrets/identity`; locally that ignored directory may be empty, so the service health check still starts but token issuance fails closed until keys are present. Create a local key pair from this service directory with `mkdir -p docker/jwt-keys && openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out docker/jwt-keys/private.pem && openssl pkey -in docker/jwt-keys/private.pem -pubout -out docker/jwt-keys/public.pem`. Configure `IDENTITY_JWT_PRIVATE_KEY_PATH`, `IDENTITY_JWT_ACTIVE_KID`, and `IDENTITY_JWT_ISSUER`. Configure `IDENTITY_JWT_PUBLIC_KEY_PATHS` as a JSON object mapping each `kid` to a public-key PEM path, including retired keys until all access tokens signed by them have expired plus clock skew. Keep keys out of the image and repository. The access-token audience is fixed to `restaurant-services`; default access TTL is 300 seconds. Refresh-token families expire after an absolute 30 days by default; the family lifetime is configurable through `IDENTITY_REFRESH_FAMILY_TTL_SECONDS`. Raw refresh tokens are never stored, only SHA-256 hashes.

## Authentication and password storage

The service uses Argon2id only; application startup fails closed if PHP does not advertise `argon2id`, or if the configured dummy verifier is not Argon2id or does not match the configured cost. The dummy verifier is a precomputed non-account hash, so startup performs no password hash operation. The `php:8.4-fpm-alpine` runtime was verified to expose `argon2id`. Default cost is 19 MiB, two iterations, and one lane (measured in the service container at about 39 ms per hash on the development host). Tune with `IDENTITY_ARGON_MEMORY_KIB`, `IDENTITY_ARGON_TIME`, and `IDENTITY_ARGON_THREADS` on production hardware after load testing; generate/set a matching `IDENTITY_DUMMY_CREDENTIAL_HASH` for any changed cost. Do not change the hash driver or silently fall back to bcrypt.

## Persistence and migration boundary

Customer email is normalized to lowercase and unique per tenant for customer principals. Scope assignment permits only `owner`, `cashier`, and `kitchen` for staff, or `customer` for customer principals. Credential material is stored only in a `credential_hash` field and hidden from model serialization. The foundation adds internal access-token signing and refresh-session persistence/rotation. This cut enforces runtime workload mTLS before login/registration/refresh/logout endpoints are added. JWKS publication and legacy account migration remain later cuts.

No legacy records are changed or deleted here. A later migration must use an explicit reversible cutover: dry-run source/target counts, copy with a stable old-ID-to-principal-ID mapping, verify tenant/email/scope parity, switch reads behind a reversible flag, and retain the source until acceptance. Rollback switches reads back; cleanup is a separate approved operation.

## Verify

```sh
LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p identity -f src/services/identity/compose.yml --profile test run --build --rm test
```
