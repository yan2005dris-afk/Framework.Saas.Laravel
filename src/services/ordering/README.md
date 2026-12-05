# Ordering service

Laravel/PHP owner for restaurant orders. It has an independently deployable runtime, private PostgreSQL container, order schema, transactional outbox, immutable line snapshots and tenant-scoped idempotency. Checkout APIs, the inventory reservation saga and lifecycle transitions follow as T2–T4.

PHP-FPM is reachable only by this service's Nginx container on an internal network. Nginx joins the shared `microservices` network, while PostgreSQL is isolated on a private network. The database has no published host port.

Run migrations with:

```sh
docker compose -f src/services/ordering/compose.yml run --rm app php artisan migrate --force
```

For isolated tests, set a disposable `DB_PASSWORD` and run:

```sh
LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=ordering-test \
  docker compose -f src/services/ordering/compose.yml --profile test run --build --rm --no-deps test
```
