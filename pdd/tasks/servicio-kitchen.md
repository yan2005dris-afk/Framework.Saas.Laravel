# Task: Microservicio Kitchen KDS

Slug: servicio-kitchen
Status: active
Date: 2026-12-04

## Context

Consumir eventos aceptados de Ordering y mantener proyección reconstruible para tablero TV, auditando acciones y solicitando transiciones autorizadas al owner Ordering.

## Specs

S1. Microservicio Kitchen KDS: Consumir eventos aceptados de Ordering y mantener proyección reconstruible para tablero TV, auditando acciones y solicitando transiciones autorizadas al owner Ordering.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear servicio y proyección KDS local reconstruible con inbox/checkpoints.
- [ ] T2: Consumir OrderAccepted/OrderStatusChanged de forma idempotente y ordenar por clave de pedido.
- [ ] T3: Exponer consultas KDS y audit trail; enviar transiciones autorizadas a Ordering con versión esperada.
- [ ] T4: Integrar vistas TV del BFF y verificar contratos, reconexión/replay y aislamiento de rol/tenant.

## Log

- L1: Task scaffolded for slug "servicio-kitchen": Microservicio Kitchen KDS.
