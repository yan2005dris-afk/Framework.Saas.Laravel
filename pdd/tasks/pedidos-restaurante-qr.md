# Task: Pedidos de restaurante por QR, delivery y contabilidad

Slug: pedidos-restaurante-qr
Status: active
Date: 2026-12-04

## Context

Completar el producto existente mediante microservicios Laravel/PHP independientes, comunicados por eventos Apache Kafka y agrupados en un monorepo. Customer por restaurante pide desde QR para mesa o delivery; personal opera una vista administrativa y un tablero visual de cocina; Accounting lleva contabilidad formal iniciando por Ecuador con país/zona horaria/moneda configurados por tenant.

## Specs

S1. Servicios y ownership/persistencia: Restaurant Profile owns tenant/regional settings, branches, tables, QR tokens and delivery policy; Identity owns staff/customer credentials and tenant-scoped authorization; Catalog owns menu, modifiers, published availability and prices; Inventory owns stock, movements and expiring reservations; Ordering owns order lifecycle, immutable line/price snapshots and durable Saga state; Kitchen owns rebuildable KDS projections/action audit; Delivery owns dispatch and minimum required delivery data; Accounting owns recorded payments, chart, immutable balanced ledger and closes; Notifications owns preferences and delivery/retry state. Every service has an independent deploy, private PostgreSQL database, credentials, schema/migrations and no cross-service SQL. Owners persist outbox with domain state; consumers persist inbox/deduplication with local effects; read projections are rebuildable and never become source of truth. Define tenant keys, retention, PII minimization, backup and deletion/anonymization policy per data class.
S2. Customer autenticado por restaurante: Un customer crea/inicia sesión en el tenant del restaurante y su email puede existir en otros tenants como otra cuenta. La autenticación/customer profile se separa de User y de los roles de staff. El cliente ve y opera únicamente sus pedidos dentro del tenant. El menú es público; iniciar sesión es requisito antes de confirmar un pedido. La sesión y el carrito deben sobrevivir al retorno del login desde QR.
S3. QR seguro y pedidos para consumir en mesa: El restaurante configura mesas y obtiene un QR por mesa con un identificador opaco/no predecible resuelto por el servidor a tenant y mesa. Al escanearlo, el menú conserva el contexto de mesa; el servidor valida que mesa, QR, tenant y customer correspondan. El pedido queda con fulfillment_type dine_in y no acepta table_id ni tenant_id manipulados como autoridad.
S4. Pedidos por delivery: El cliente autenticado puede elegir delivery, guardar/ingresar dirección e instrucciones; el pedido se distingue de dine_in y muestra contexto de entrega a caja y cocina. El tenant configura disponibilidad y cargos de entrega según su perfil. Esta etapa no incluye marketplace, asignación/rastreo de repartidores ni proveedor de pagos en línea.
S5. Operación de caja y cocina: El personal autorizado consulta pedidos en tabla/lista y en un tablero visual legible en una TV. Cada tarjeta incluye ticket, hora/antigüedad, líneas, canal, mesa o resumen de delivery y estado. La UI refleja transiciones válidas por canal y rol; el tablero refresca datos del servidor. La administración puede consultar pedidos por día, canal y estado.
S6. Configuración regional por tenant: Cada tenant declara país ISO, zona horaria IANA, moneda ISO y locale; Ecuador es el primer perfil, sin condicionar el modelo a Ecuador. Guardar instantes en UTC y presentar/cortar días contables con la zona horaria configurada para ese restaurante. Las reglas fiscales/contables se proveen mediante perfiles/adaptadores por país.
S7. Contabilidad diaria formal: Definir un módulo Accounting dueño de métodos de pago registrados, cuentas contables, asientos balanceados, libro diario/caja y reportes de cierre por día/tenant. Los asientos se originan desde eventos financieros idempotentes y auditables; los cambios correctivos generan reversos, no borran historia. Ecuador es el primer perfil. Antes de aplicar impuestos, emitir documentos fiscales o afirmar cumplimiento, especificar y validar los requisitos ecuatorianos con fuente oficial y asesor contable. No integrar pasarela de pago en línea en esta fase.
S8. Comando por voz nice-to-have: Después del flujo principal, permitir que cocina pronuncie número de ticket o platillo y un comando como «despachado». La app confirma el ticket/acción reconocidos, ejecuta solo una transición autorizada, registra el actor y ofrece feedback/undo inmediato. No ejecutar por audio ambiente ambiguo; la operación visual/manual sigue disponible y la falta de soporte de voz no bloquea el tablero.
S9. Seguridad y preservación: Mantener aislamiento tenant en cuentas, QR, mesas, pedidos, delivery y ledger; calcular precios, stock, cargos, impuestos y totales en servidor; vincular customer desde la sesión. Migraciones hacia delante preservan pedidos y perfiles Customer existentes. Perfiles guest históricos no se vinculan automáticamente a una cuenta sin verificación de identidad.
S10. Kafka reliability: Versionar esquemas; usar event_id, tenant_id, aggregate_id, UTC timestamp, correlation/causation IDs; partition key per order; transactional outbox, idempotent consumers, bounded retry/DLQ/replay, topic ACL/TLS, PII minimization and observability. Ordering is guaranteed only within a partition; no cross-database exactly-once assumption.
S11. Contract testing: Pact consumer-driven contracts for synchronous HTTP API consumers/providers and asynchronous Kafka message producers/consumers where PHP tool support fits. Publish pacts and verification results to Pact Broker; gate deployments with can-i-deploy against deployed versions. Versioned Kafka schemas and compatibility checks remain mandatory; Pact does not replace schema validation or broker/integration tests. T1 verifies PHP message-pact support and selects the concrete contract tooling before implementation.

## Tasks

- [ ] T1: Kafka foundation, ownership and contracts: Publish service responsibility/data ownership matrix, deployable service template, API/event boundaries, versioned schemas, local Kafka/Compose, health checks, outbox/inbox, retry/DLQ, validate PHP/Laravel Kafka client and Pact HTTP/message support, and define Pact Broker + can-i-deploy CI gates.
- [ ] T2: Restaurant Profile service: Own tenants, country/timezone/currency/locale, tables and QR credentials; deploy with a private database.
- [ ] T3: Identity service: Own staff and tenant-scoped customer accounts with distinct authorization; preserve guest history without unsafe account claims.
- [ ] T4: Catalog service: Own menu/products/prices and public menu queries; publish versioned catalog events.
- [ ] T5: Inventory service: Own stock and reservations; idempotently handle reservation/release requests and publish outcomes.
- [ ] T6: Ordering service and Saga: Own orders, snapshots, channels and lifecycle; create dine-in order from validated QR and coordinate inventory reservation via Kafka, including rejection/compensation.
- [ ] T7: Kitchen service and KDS: Consume accepted orders into TV-ready ticket projections; send authorized transitions to Ordering and reflect resulting events.
- [ ] T8: Delivery service: Own delivery dispatch state and consume delivery orders; publish dispatch/completion events without marketplace or courier tracking in this scope.
- [ ] T9: Accounting service: Own manual payments, chart of accounts, journal entries and close, consuming financial events idempotently; no online payment gateway.
- [ ] T10: Ecuador accounting profile: Configure legal/accounting adapter and daily reports per tenant after validating obligations with official sources and advisor; keep other countries pluggable.
- [ ] T11: Notifications service: Consume order/accounting events and notify customer/staff without blocking order processing.
- [ ] T12: Voice nice-to-have: Add a voice consumer/action after the visible workflow is stable; match, confirm/undo, authorize and audit dispatch.

## Log

- L1: Task scaffolded for slug "pedidos-restaurante-qr": Pedidos de restaurante por QR, delivery y contabilidad.
- L2: Decisión de producto: customer se registra e inicia sesión por restaurante; la misma persona puede tener cuentas independientes por tenant.
- L3: Decisión de producto: contabilidad formal con Ecuador como jurisdicción inicial; el país, zona horaria, moneda y perfil fiscal/contable se configuran por tenant para admitir otros países. Validar el alcance fiscal con fuentes oficiales y asesor antes de implementarlo.
- L4: El usuario pidió servicios independientes, pequeños y comunicados mediante Apache Kafka; el plan cambia de monolito modular a microservicios reales, con monorepo y bases de datos separadas por servicio.
- L5: Se recomienda Kafka para eventos de dominio/workflows y HTTP síncrono para lecturas y comandos de checkout que necesitan respuesta inmediata. Orden e inventario se coordinan con Saga/outbox e idempotencia; no se asume una transacción distribuida.
