# Task: Microservicio Ordering

Slug: servicio-ordering
Status: active
Date: 2026-12-04

## Context

Poseer agregado de pedido, snapshots inmutables, canales mesa/delivery, lifecycle autoritativo y Saga durable de checkout coordinada con Inventory; base privada y contratos pactados.

## Specs

S1. Microservicio Ordering: Poseer agregado de pedido, snapshots inmutables, canales mesa/delivery, lifecycle autoritativo y Saga durable de checkout coordinada con Inventory; base privada y contratos pactados.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear skeleton, DB privada, outbox y modelo Order con líneas snapshot y claves idempotentes.
- [ ] T2: Implementar checkout autenticado para mesa/delivery; validar QR/tenant y calcular precio/cargos desde servicios dueños.
- [ ] T3: Implementar Saga durable de inventario con reservado/rechazado, timeout, compensación y deduplicación.
- [ ] T4: Implementar lifecycle y APIs de consulta/transición; publicar eventos versionados y verificar Pact con BFF/consumidores.

## Log

- L1: Task scaffolded for slug "servicio-ordering": Microservicio Ordering.
