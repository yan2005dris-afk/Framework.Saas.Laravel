# Identity service foundation

Independent Laravel 13/PHP 8.4 service with its own PostgreSQL database and private DB network. This foundation stores tenant-bound principal records and scopes that match `src/contracts/schemas/v1/principal-context.schema.json`. Tenant UUIDs are opaque references supplied only by trusted service context; there is no foreign key or query into Profile's database.

## Local run

Create the shared `microservices` Docker network, then set local secrets and start the service:

```sh
export APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"
export DB_PASSWORD="choose-a-local-password"
docker compose -p identity -f src/services/identity/compose.yml up -d --build --wait
docker compose -p identity -f src/services/identity/compose.yml exec -T app php artisan migrate --force
curl --fail http://localhost:8082/up
curl --fail http://localhost:8082/api/v1/health
```

PostgreSQL has no published host port. Use a distinct secret per environment; `identity_pg_data` belongs only to this service.

## Token key configuration

Access tokens use RS256 with a private RSA key of at least 2048 bits. Compose mounts `${IDENTITY_JWT_KEYS_DIR:-./docker/jwt-keys}` read-only at `/run/secrets/identity`; locally that ignored directory may be empty, so the service health check still starts but token issuance fails closed until keys are present. Create a local key pair from this service directory with `mkdir -p docker/jwt-keys && openssl genpkey -algorithm RSA -pkeyopt rsa_keygen_bits:2048 -out docker/jwt-keys/private.pem && openssl pkey -in docker/jwt-keys/private.pem -pubout -out docker/jwt-keys/public.pem`. Configure `IDENTITY_JWT_PRIVATE_KEY_PATH`, `IDENTITY_JWT_ACTIVE_KID`, and `IDENTITY_JWT_ISSUER`. Configure `IDENTITY_JWT_PUBLIC_KEY_PATHS` as a JSON object mapping each `kid` to a public-key PEM path, including retired keys until all access tokens signed by them have expired plus clock skew. Keep keys out of the image and repository. The access-token audience is fixed to `restaurant-services`; default access TTL is 300 seconds. Refresh-token families expire after an absolute 30 days by default; the family lifetime is configurable through `IDENTITY_REFRESH_FAMILY_TTL_SECONDS`. Raw refresh tokens are never stored, only SHA-256 hashes.

## Persistence and migration boundary

Customer email is normalized to lowercase and unique per tenant for customer principals. Scope assignment permits only `owner`, `cashier`, and `kitchen` for staff, or `customer` for customer principals. Credential material is stored only in a `credential_hash` field and hidden from model serialization. This cut adds internal access-token signing and refresh-session persistence/rotation; login/registration/refresh/logout HTTP endpoints, runtime workload mTLS enforcement, JWKS publication, and legacy account migration remain later cuts.

No legacy records are changed or deleted here. A later migration must use an explicit reversible cutover: dry-run source/target counts, copy with a stable old-ID-to-principal-ID mapping, verify tenant/email/scope parity, switch reads behind a reversible flag, and retain the source until acceptance. Rollback switches reads back; cleanup is a separate approved operation.

## Verify

```sh
LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p identity -f src/services/identity/compose.yml --profile test run --build --rm test
```
