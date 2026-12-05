# Ordering service

Laravel/PHP owner for restaurant orders. This first PR adds the deployable runtime, a service health endpoint and private PostgreSQL container. T1's order schema, transactional outbox and tenant-scoped idempotency are in the stacked persistence PR. Checkout APIs, the inventory reservation saga and lifecycle transitions follow as T2–T4.

PHP-FPM is reachable only by this service's Nginx container on an internal network. Nginx joins the shared `microservices` network, while PostgreSQL is isolated on a private network. The database has no published host port.

Run the isolated service tests with:

```sh
docker compose -f src/services/ordering/compose.yml run --rm app php artisan migrate --force
```

For isolated tests, set a disposable `DB_PASSWORD` and run:

```sh
LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=ordering-test \
  docker compose -f src/services/ordering/compose.yml --profile test run --build --rm --no-deps test
```
