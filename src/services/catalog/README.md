# Catalog service

Laravel/PHP 8.4 service for categories, products, variants/SKUs, modifiers, prices and availability. Tenant/branch UUIDs are opaque Profile references; there are no cross-service foreign keys. The public menu resolves tenant and branch slugs through Restaurant Profile (`PROFILE_SERVICE_URL`) before querying Catalog.

## Run locally
Start the `microservices` Docker network; export `APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"` and `DB_PASSWORD`; then run `docker compose -p catalog -f src/services/catalog/compose.yml up -d --build --wait`. Set `PROFILE_SERVICE_URL` if Restaurant Profile uses another network hostname (default: `http://restaurant-profile-web`). Public menu: `GET /api/v1/tenants/{tenantSlug}/branches/{branchSlug}/menu`.
Migrate and check health: `docker compose -p catalog -f src/services/catalog/compose.yml exec -T app php artisan migrate --force`; `curl --fail http://localhost:8082/api/v1/health`.
Test: `LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p catalog -f src/services/catalog/compose.yml --profile test run --build --rm test`.
PostgreSQL has its own volume and private internal network. Administrative writes and event publication remain later cuts.
