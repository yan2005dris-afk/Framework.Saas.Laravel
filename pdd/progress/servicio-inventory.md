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
- **Pendiente**: deployable Inventory, reservas transaccionales/expiración, inbox/outbox propio y Pact de message handler.
- **Validación del corte**: esquemas JSON Schema Draft 2020-12 válidos; ejemplos de reserve/result y contraejemplos de ajuste/rechazo validados. Linter AsyncAPI no disponible (`not_run`).
