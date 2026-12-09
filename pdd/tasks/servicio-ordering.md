# Task: Microservicio Ordering

Slug: servicio-ordering
Status: active
Date: 2026-12-04

## Context

Poseer agregado de pedido, snapshots inmutables, canales mesa/delivery, lifecycle autoritativo y Saga durable de checkout coordinada con Inventory; base privada y contratos pactados.

## Specs

S1. Microservicio Ordering: Poseer agregado de pedido, snapshots inmutables, canales mesa/delivery, lifecycle autoritativo y Saga durable de checkout coordinada con Inventory; base privada y contratos pactados.

## Tasks

- [x] T1: Crear skeleton, DB privada, outbox y modelo Order con líneas snapshot y claves idempotentes.
- [ ] T2: Implementar checkout autenticado para mesa/delivery; validar QR/tenant y calcular precio/cargos desde servicios dueños.
- [ ] T3: Implementar Saga durable de inventario con reservado/rechazado, timeout, compensación y deduplicación.
- [ ] T4: Implementar lifecycle y APIs de consulta/transición; publicar eventos versionados y verificar Pact con BFF/consumidores.

## Log

- L1: Task scaffolded for slug "servicio-ordering": Microservicio Ordering.
- L2: T1 establece runtime privado, esquema de pedidos y snapshots inmutables, idempotencia tenant-scoped y outbox transaccional; checkout, Saga y lifecycle siguen en T2–T4.
- L3: T1 se entrega en dos PR apilados por el límite de 600 líneas: runtime primero, persistencia/outbox después.
- L4: T1 implementada en PRs apilados: runtime (#48) y persistencia/outbox; las specs T2–T4 siguen pendientes.
