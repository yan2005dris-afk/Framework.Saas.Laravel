# Ordering T1 apply evidence

## Scope delivered

- Added an independently deployable Laravel 13/PHP 8.4 service at `src/services/ordering`.
- Isolated PHP-FPM from the shared `microservices` network; only Nginx joins that network. PostgreSQL has its own internal network and volume.
- Added private order/order-item tables, tenant-scoped idempotency uniqueness, request hashes and immutable product/variant/modifier snapshots.
- Added an outbox table and writer that requires an active database transaction. The rollback test proves a failed order write cannot leave an event behind.
- The writer validates required fields, event naming, schema version, RFC 3339 timestamp, object payload and rejects fields outside the shared event envelope schema.
- Added the Ordering test image and suite to the Pact provider CI workflow so persistence invariants run for each PR.
- Checkout HTTP, pricing reads, Inventory reservation Saga and lifecycle commands remain out of T1; they are tracked in T2–T4.

## Verification

| Check | Result |
|---|---|
| `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=ordering-test docker compose -p ordering-foundation --profile test run --build --rm --no-deps test` | Passed: 8 tests, 20 assertions, PHP 8.4.28 |
| `docker compose -f src/services/ordering/compose.yml config -q` | Passed |
| `git diff --check` | Passed |
