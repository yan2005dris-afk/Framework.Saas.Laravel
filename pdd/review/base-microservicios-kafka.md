# Plan: Base de microservicios, Kafka y contratos

Status: review

## 1. Descripción y alcance
Establecer runtime compartido mínimo de plataforma, contratos HTTP/eventos versionados, outbox/inbox, Kafka local, Pact Broker, gates de compatibilidad y plantilla de deploy independiente. No implementar lógica de dominio de servicios.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de pedidos-restaurante-qr aprobado. Bloquea el inicio de servicios independientes hasta acordar contratos, runtime y pruebas de compatibilidad.

## 3. Specs numeradas
- **S1**: Base de microservicios, Kafka y contratos — Establecer runtime compartido mínimo de plataforma, contratos HTTP/eventos versionados, outbox/inbox, Kafka local, Pact Broker, gates de compatibilidad y plantilla de deploy independiente. No implementar lógica de dominio de servicios.

## 4. Contrato de entrada
Entradas: decisiones del plan padre, dominios/eventos y APIs iniciales, entorno Docker actual. Acordar envelope Kafka, naming/versionado, OpenAPI, topología local, outbox/inbox y Pact.

## 5. Contrato de salida
Salida: documentación de arquitectura y ownership; contratos iniciales versionados; broker Kafka local; template ejecutable Laravel/PHP con health check; Pact HTTP/message y Broker en CI con can-i-deploy; cliente Kafka decidido con spike reproducible. Sin lógica de negocio.

## 6. Seguridad y resiliencia
- Kafka sin PII innecesaria, ACL/TLS por ambiente, secretos fuera de git. Reintentos acotados, DLQ y replay auditado; las pruebas de contrato no sustituyen integración con Kafka.

## 7. Archivos afectados
- docs/architecture/**; contracts/**; infra/kafka/**; docker-compose.yml; CI y scaffolding de servicios.

## Entrega T1 y decisiones (2026-12-04)
- Ownership: `src/apps/restaurant-web` queda reservado al BFF; la app actual no se mueve. Cada servicio es dueño de su despliegue y base privada; `src/contracts` contiene OpenAPI, envelope JSON Schema y Pact.
- Runtime: Laravel 13/PHP 8.4, Nginx 1.30, health `/up` + `/api/v1/health`, Kafka 3.9.2 KRaft local y `rdkafka` 6.0.5. Pact HTTP/message genera contratos de ejemplo; FFI sólo existe en el stage de tests. Sin lockfile, Composer resuelve rangos al build.
- Alcance: no hay lógica de dominio. S1 sigue `progress`: outbox/inbox y Pact provider/Broker/`can-i-deploy` en CI siguen requeridos por el plan completo, pero fuera de este T1.
- Corte de entrega: `feature/t1-platform-contracts-rebased` contiene documentación, Kafka y contratos (218 líneas sobre el plan de servicios); `feature/t1-service-template-rebased` apila el runtime Laravel y sus pruebas (446 líneas contra el primer corte). PRs #22 y #23 están abiertos y apilados.

## Reporte de verificación
| Spec | Requerido | Comando / CI job | Estado | Resultado observado | Salida |
|---|---|---|---|---|---|
| S1 | sí, T1 | `docker compose -f infra/kafka/compose.yml config --quiet && docker compose -f infra/kafka/compose.yml up -d --wait` | passed | exit 0; `kafka-kafka-1 Healthy` | stdout local |
| S1 | sí, T1 | `LOCAL_UID=1000 LOCAL_GID=1000 docker compose -f src/services/_template/compose.yml --profile test config --quiet && LOCAL_UID=1000 LOCAL_GID=1000 docker compose -f src/services/_template/compose.yml --profile test build test` | passed | exit 0; `template-test Built` | stdout local |
| S1 | sí, T1 | `LOCAL_UID=1000 LOCAL_GID=1000 docker compose -f src/services/_template/compose.yml --profile test run --rm test` | passed | exit 0; PHPUnit: 4 tests, 9 assertions | [Pact async](../../src/contracts/pacts/pact-example-consumer-service-template-events.json), [Pact HTTP](../../src/contracts/pacts/restaurant-web-service-template-http.json) |
| S1 | sí, T1 | `docker run --rm -v "$PWD/src/contracts:/contracts:ro" redocly/cli:latest lint /contracts/openapi/v1/platform-health.yaml` | passed | exit 0; API description valid | [OpenAPI](../../src/contracts/openapi/v1/platform-health.yaml) |
| S1 | sí, T1 | `python3 -c 'import json; from jsonschema import Draft202012Validator, FormatChecker; schema=json.load(open("src/contracts/events/v1/event-envelope.schema.json")); event=json.load(open("src/contracts/pacts/pact-example-consumer-service-template-events.json"))["messages"][0]["contents"]["event"]; Draft202012Validator.check_schema(schema); Draft202012Validator(schema, format_checker=FormatChecker()).validate(event); print("Draft 2020-12 schema valid; Pact event validates")' && python3 -m json.tool src/contracts/pacts/pact-example-consumer-service-template-events.json >/dev/null && python3 -m json.tool src/contracts/pacts/restaurant-web-service-template-http.json >/dev/null` | passed | exit 0; schema and event valid; both Pact JSON parse | [Event schema](../../src/contracts/events/v1/event-envelope.schema.json) |
| S1 | sí, T1 | `APP_KEY="base64:$(openssl rand -base64 32 \| tr -d '\n')" docker compose -f src/services/_template/compose.yml up -d --build --wait && docker compose -f src/services/_template/compose.yml exec -T app php -r 'var_export(extension_loaded("FFI")); echo PHP_EOL;'` | passed | exit 0; app/web healthy; runtime FFI `false` | stdout local |
| S1 | sí, T1 | `curl --fail --silent --show-error http://localhost:8080/up && printf '\n' && curl --fail --silent --show-error http://localhost:8080/api/v1/health` | passed | exit 0; “Application up”; `{"status":"up","service":"service-template","version":"0.1.0"}` | stdout local |
| S1 | sí, T1 | `docker compose -f src/services/_template/compose.yml exec -T -e KAFKA_PROBE_TOPIC=platform.probe42.v1 app php scripts/kafka-smoke.php` | passed | exit 0; fresh-topic Kafka round-trip passed (`b6fb68fe277c40f0`) | stdout local |
| S1 | sí, plan completo | CI job para Pact provider/Broker/`can-i-deploy`; no hay workflow CI configurado | not_run | Sin job ni logs; pendiente fuera de T1 | no disponible |
| S1 | sí, plan completo | Pruebas de outbox/inbox, fallo/reintento y consistencia transaccional; no se implementan en T1 | not_run | Requisito pendiente, no se ejecutó | no disponible |

## Verificación del segundo corte (2026-12-04)
- `LOCAL_UID=1000 LOCAL_GID=1000 docker compose -f src/services/_template/compose.yml --profile test config --quiet && LOCAL_UID=1000 LOCAL_GID=1000 docker compose -f src/services/_template/compose.yml --profile test run --build --rm test`: exit 0; PHPUnit 12.5.47, 4 tests y 9 assertions.
- `docker compose -f infra/kafka/compose.yml config --quiet`: exit 0.
- JSON de Pact parseado y schema Draft 2020-12 validado con `jsonschema`: exit 0.

## T4: Pact provider gates (2026-12-04)
- `docker compose -f infra/pact/compose.yml up -d --wait --force-recreate postgres broker`: exit 0; ambos servicios saludables.
- Generación de pacts y publicación al Broker: PHPUnit 2 tests, 5 assertions; se publicaron `restaurant-web` y `pact-example-consumer`.
- Verificación HTTP y async desde el Broker: PHPUnit 2 tests, 6 assertions; verificaciones del provider publicadas.
- `can-i-deploy` para `service-template-http:local` y `service-template-events:local`: ambos respondieron `Computer says yes`. El Broker advirtió que no se indicó environment; el README documenta que el gate real de release debe usar `--to <environment>` y registrar deployments.
- El workflow de CI ejecuta publicación, verificación y `can-i-deploy`; los secrets para un Broker compartido son opcionales. Sin ellos, el Broker efímero no puede decidir compatibilidad con versiones independientes de otros servicios.

## T5: Outbox e inbox transaccionales (2026-12-04)
- `docker compose -f src/services/_template/compose.yml --profile test run --build --rm test ./vendor/bin/phpunit tests/Feature/OutboxInbox`: exit 0; PHPUnit 12.5.47, 9 tests y 38 assertions.
- Outbox: exige transacción de dominio al registrar el evento; el relay reclama con lease, aplica backoff acotado, confirma entregas, envía a DLQ tras el máximo de intentos y registra replay con actor/motivo requeridos en la misma transacción del reset.
- Inbox: deduplica por consumer/event, valida el hash del envelope en redelivery y guarda inbox junto con el efecto del handler en una transacción.
- Entrega at-least-once: una caída después de publicar y antes de confirmar puede redeliver; cada consumer debe ser idempotente. El relay recibe un callback para publicar; cada servicio conecta su worker/adapter Kafka al iniciar su implementación.
