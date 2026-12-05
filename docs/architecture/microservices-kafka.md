# Microservices platform boundary

## Ownership

- `src/apps/restaurant-web` contains the existing Laravel web application. Its runtime and routes stay unchanged during the directory migration; extraction into a dedicated BFF remains a later architectural decision.
- Each `src/services/<name>` owns its HTTP API, database, migrations, secrets and data lifecycle. Services never read another service's database.
- `src/contracts` owns versioned OpenAPI, event schemas and Pact artifacts; `infra` owns local shared infrastructure only. Kafka carries asynchronous domain events; HTTP is for synchronous queries/commands that need an immediate response.

## Runtime and event boundary

The initial template will use Laravel 13, PHP 8.4, PHP-FPM and Nginx. `/up` is the process health endpoint; `/api/v1/health` is the versioned service contract. The local Kafka broker is single-node KRaft for development, not production. Events use the versioned envelope in `src/contracts/events/v1/event-envelope.schema.json`; consumers must tolerate duplicate delivery and ignore unsupported schema versions, while producers preserve published field meanings. Tenant, correlation and causation identifiers travel in the envelope; do not put credentials or unnecessary personal data in events.

## Compatibility and deferred reliability work

The template generates consumer-side HTTP and asynchronous-message Pact examples under `src/contracts/pacts`. Provider verification, Pact Broker publication and `can-i-deploy` remain pending as explicit T4 work in the PDD task. Transactional outbox/inbox, idempotent persistence, retry/redelivery and dead-letter handling remain explicit T5 work. Neither is claimed as implemented by this base. Production deployment must add authenticated/encrypted Kafka, per-service ACLs, topic retention/replication, secret management, observability and an approved schema-compatibility policy before carrying production traffic.

For local verification, start Kafka with `docker compose -f infra/kafka/compose.yml up -d --wait`, then run `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) docker compose -f src/services/_template/compose.yml --profile test run --rm test`. Build the service with its compose file and set `APP_KEY`; use `php scripts/kafka-smoke.php` for a broker round-trip.
