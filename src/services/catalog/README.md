# Catalog service

Laravel/PHP 8.4 service for categories, products, variants/SKUs, modifiers, prices and availability. Tenant/branch UUIDs are opaque Profile references; there are no cross-service foreign keys.

## Run locally
Start the `microservices` Docker network; export `APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"` and `DB_PASSWORD`; then run `docker compose -p catalog -f src/services/catalog/compose.yml up -d --build --wait`.
Migrate and check health: `docker compose -p catalog -f src/services/catalog/compose.yml exec -T app php artisan migrate --force`; `curl --fail http://localhost:8082/api/v1/health`.
Test: `LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p catalog -f src/services/catalog/compose.yml --profile test run --build --rm test`.
PostgreSQL has its own volume and private internal network. Menu reads, admin writes and event publication remain later cuts.
