# Inventory service

Laravel/PHP service owning branch-level stock and an append-only movement ledger. Tenant/branch references are opaque Profile UUIDs and SKUs are Catalog variant identifiers; no foreign keys or reads cross service databases.

## Local run

Start the shared `microservices` network, set `APP_KEY` and `DB_PASSWORD`, then run `docker compose -p inventory -f src/services/inventory/compose.yml up -d --build --wait`. Apply schema with `docker compose -p inventory -f src/services/inventory/compose.yml exec -T app php artisan migrate --force`. Health endpoints are `http://localhost:8084/up` and `/api/v1/health`.

PostgreSQL has no published port and uses an internal network and independent named volume. Use managed credentials/network in deployments.

## Verification

`LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p inventory -f src/services/inventory/compose.yml --profile test run --build --rm test`

This cut stores stock and movements only. Reservation/inbox/outbox persistence is the next stacked PR; Kafka handlers and reserve/release/adjust flows follow after that.
