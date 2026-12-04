# Task: Microservicio Inventory

Slug: servicio-inventory
Status: active
Date: 2026-12-04

## Context

Poseer existencias, movimientos y reservas expuestas mediante comandos/eventos idempotentes y Kafka; aislar PostgreSQL, outbox/inbox y expiración de reservas.

## Specs

S1. Microservicio Inventory: Poseer existencias, movimientos y reservas expuestas mediante comandos/eventos idempotentes y Kafka; aislar PostgreSQL, outbox/inbox y expiración de reservas.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear servicio y esquema privado de existencias, movimientos, reservas e inbox/outbox.
- [ ] T2: Implementar ajuste de stock auditado y consulta de disponibilidad por contrato.
- [ ] T3: Implementar reserva/liberación idempotente con expiración y control de concurrencia; publicar reservado/rechazado.
- [ ] T4: Pact message tests + pruebas de redelivery, duplicados, DLQ y compensación de reservas.

## Log

- L1: Task scaffolded for slug "servicio-inventory": Microservicio Inventory.
