# Task: Base de microservicios, Kafka y contratos

Slug: base-microservicios-kafka
Status: active
Date: 2026-12-04

## Context

Establecer runtime compartido mínimo, contratos versionados, Kafka local y plantilla de deploy independiente. No implementar lógica de dominio.

## Specs

S1. Base de microservicios, Kafka y contratos: establecer runtime mínimo, contratos HTTP/eventos versionados, Kafka local y plantilla independiente. No implementar lógica de dominio.

## Tasks

- [x] T1: Decidir layout `src/apps/restaurant-web`, `src/services/*`, `src/contracts` e `infra`; documentar runtime y ownership en `docs/architecture/microservices-kafka.md`.
- [x] T2: Crear plantilla Laravel/PHP con Dockerfile, health checks, configuración y migraciones aisladas; validar cliente productor/consumer Kafka.
- [x] T3: Acordar y publicar contratos versionados HTTP/OpenAPI y envelope/event schemas; crear Kafka local y políticas de compatibilidad.
- [x] T4: Verificar proveedores HTTP/messaging, publicar Pact en Broker y ejecutar `can-i-deploy` en CI.
- [ ] T5: Implementar outbox/inbox transaccional con idempotencia, reintentos/redelivery y pruebas de consistencia.

## Log

- L1: Task scaffolded for slug "base-microservicios-kafka": Base de microservicios, Kafka y contratos.
