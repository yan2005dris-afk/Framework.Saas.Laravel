# Plan: Microservicio Ordering

Status: progress

## 1. Descripción y alcance
Poseer agregado de pedido, snapshots inmutables, canales mesa/delivery, lifecycle autoritativo y Saga durable de checkout coordinada con Inventory; base privada y contratos pactados.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work Unit decomposition: contratos y skeleton; agregado y persistencia/outbox; Saga de inventario; APIs y verificación Pact.

## 2. Dependencias previas
- Depende de base-microservicios-kafka, Profile, Identity, Catalog e Inventory. Se implementa después de cerrar sus contratos.

## 3. Specs numeradas
- **S1**: Microservicio Ordering — Poseer agregado de pedido, snapshots inmutables, canales mesa/delivery, lifecycle autoritativo y Saga durable de checkout coordinada con Inventory; base privada y contratos pactados.

## 4. Contrato de entrada
BFF envía checkout autenticado con customer desde token, QR opaco o datos de delivery, fulfillment y líneas product_id/cantidad; el servidor obtiene precio y valida contexto a través de APIs/contratos acordados.

## 5. Contrato de salida
Salida: dueño del pedido y estados autoritativos; snapshots de línea/precio/cargo/moneda; Saga durable e idempotente para reservar inventario; outbox y APIs de consulta/transición con Pact; eventos accepted/rejected/status versionados.

## 6. Seguridad y resiliencia
- No confiar en importe, tenant/customer/table/estado del navegador. Outbox atómico, dedupe checkout, Saga con timeout/compensación; impedir doble cargo/cierre aunque pago sea manual.

## 7. Archivos afectados
- src/services/ordering/**; contracts/http/**; contracts/events/**; pactos BFF, Inventory, Kitchen, Delivery y Accounting.

## Estado de implementación
- T1 en curso, dividido en PRs apilados para respetar el máximo de 600 líneas: PR1 runtime/redes/health; PR2 persistencia privada, outbox, snapshots inmutables e idempotencia por tenant.
- T2–T4 pendientes: checkout y lectura de precios/contexto desde los servicios dueños; Saga de reserva; lifecycle, APIs y Pact.
