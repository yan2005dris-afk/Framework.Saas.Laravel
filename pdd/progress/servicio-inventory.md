# Plan: Microservicio Inventory

Status: progress

## 1. Descripción y alcance
Poseer existencias, movimientos y reservas expuestas mediante comandos/eventos idempotentes y Kafka; aislar PostgreSQL, outbox/inbox y expiración de reservas.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de `base-microservicios-kafka` y del contrato producto/variante/SKU de Catalog, no del despliegue de Catalog. No consulta su base de datos.
- Congela los comandos idempotentes de reserva/liberación y sus eventos de resultado antes de implementar en paralelo con la tanda. Ordering consume esos resultados cuando se integre; Inventory puede desarrollarse antes con contratos Pact/message.

## 3. Specs numeradas
- **S1**: Microservicio Inventory — Poseer existencias, movimientos y reservas expuestas mediante comandos/eventos idempotentes y Kafka; aislar PostgreSQL, outbox/inbox y expiración de reservas.

## 4. Contrato de entrada
Comandos idempotentes reserve/release/adjust por tenant, orden e ítems; no leer DB del Catalog u Ordering.

## 5. Contrato de salida
Salida: ledger de movimientos, cantidades disponibles y reservas con expiración; resultado reservado/rechazado publicado por outbox; PostgreSQL privada e inbox dedupe.

## 6. Seguridad y resiliencia
- Bloqueo/consistencia ante checkout concurrente; no reservar dos veces el mismo command_id; compensar/reintentar con límites; auditar ajustes.

## 7. Archivos afectados
- src/services/inventory/**; contracts/events/**; infraestructura Kafka; Pact de message handlers.

## Corte de contratos de fase 1
- **Contrato congelado** en `src/contracts/asyncapi/v1/inventory.yaml` y `src/contracts/schemas/v1/inventory-*.schema.json`: comandos reserve/release/adjust y resultados aceptado/rechazado/liberado/aplicado sobre el envelope común. Los rechazos incluyen código estable.
- `command_id` es clave idempotente bajo `(tenant_id, command_id)`: el duplicado idéntico retorna el resultado registrado; reutilizarlo con payload distinto se rechaza sin mutar stock. Reserve/release usan cantidades positivas; adjust acepta delta entero firmado no nulo. Resultados repiten `command_type` para expresar si cada ítem lleva `quantity` o `delta`, junto al stock disponible resultante. Cada ítem usa el SKU de una variante de Catalog.
- **Corte T1a listo para revisión**: deployable Inventory con PostgreSQL privada, health checks, stock por tenant/sucursal/SKU y ledger append-only de movimientos. Constraint de DB impide reservar más que el stock disponible; FK compuesta impide asociar movimientos a otro tenant/branch/SKU; triggers PG/SQLite rechazan UPDATE/DELETE del ledger y se eliminan en rollback. Las referencias externas son UUID opacos, sin FK a Profile/Catalog.
- **T1b (persistencia)**: añade reservas e ítems con idempotencia única por `(tenant_id, command_id)` y `command_hash` persistido para que el consumidor detecte payloads distintos bajo la misma clave. Las FKs compuestas validan el tenant/sucursal tanto contra la reserva como contra el stock. La base impide cantidades `<= 0` mediante CHECK en PostgreSQL y triggers en SQLite. Añade modelos y tablas inbox/outbox adaptados del template. Sin consumidores Kafka, handlers reserve/release, reintentos, expiración ejecutable ni publicación.
- **Pendiente después de T1b**: handler Kafka idempotente, expiración y Pact de message handler; implementar esos flujos en un corte separado.
- **Validación T1a**: PHPUnit **6 tests, 11 assertions**; Compose `config --quiet` exit 0 con `DB_PASSWORD` configurado; `git diff --check` limpio; diff T1a contra `origin/develop`: **579 líneas**. PostgreSQL real/concurrente: `not_run` (suite SQLite). Linter AsyncAPI no disponible (`not_run`).
- **Validación T1b**: Docker Compose test profile **9 tests, 17 assertions**; Compose `config --quiet` exit 0 con `DB_PASSWORD` temporal; `git diff --check` limpio; cambio de trabajo estimado **268 líneas** contra `origin/develop` (incluidos archivos nuevos; dentro del límite de 600). PostgreSQL real/concurrente: `not_run`.
