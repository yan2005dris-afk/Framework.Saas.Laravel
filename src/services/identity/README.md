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

## Persistence and migration boundary

Customer email is normalized to lowercase and unique per tenant for customer principals. Scope assignment permits only `owner`, `cashier`, and `kitchen` for staff, or `customer` for customer principals. Credential material is stored only in a `credential_hash` field and hidden from model serialization. Login/registration endpoints, authentication transport, sessions/tokens, and legacy account migration are not part of this foundation.

No legacy records are changed or deleted here. A later migration must use an explicit reversible cutover: dry-run source/target counts, copy with a stable old-ID-to-principal-ID mapping, verify tenant/email/scope parity, switch reads behind a reversible flag, and retain the source until acceptance. Rollback switches reads back; cleanup is a separate approved operation.

## Verify

```sh
LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p identity -f src/services/identity/compose.yml --profile test run --build --rm test
```
