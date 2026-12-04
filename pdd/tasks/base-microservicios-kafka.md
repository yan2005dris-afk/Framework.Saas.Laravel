# Task: Base de microservicios, Kafka y contratos

Slug: base-microservicios-kafka
Status: active
Date: 2026-12-04

## Context

Establecer runtime compartido mínimo de plataforma, contratos HTTP/eventos versionados, outbox/inbox, Kafka local, Pact Broker, gates de compatibilidad y plantilla de deploy independiente. No implementar lógica de dominio de servicios.

## Specs

S1. Base de microservicios, Kafka y contratos: Establecer runtime compartido mínimo de plataforma, contratos HTTP/eventos versionados, outbox/inbox, Kafka local, Pact Broker, gates de compatibilidad y plantilla de deploy independiente. No implementar lógica de dominio de servicios.

## Tasks

- [ ] T1: Decidir layout `src/apps/restaurant-web`, `src/services/*`, `src/contracts` e `infra`; documentar decisiones de runtime y DB privadas.
- [ ] T2: Crear plantilla Laravel/PHP con Dockerfile, health checks, configuración y migraciones aisladas; validar cliente productor/consumer Kafka.
- [ ] T3: Acordar y publicar contratos versionados HTTP/OpenAPI y envelope/event schemas; crear Kafka local y políticas de compatibilidad.
- [ ] T4: Agregar outbox/inbox de referencia y fixtures de Pact HTTP + mensajes; verificar PHP toolchain, Pact Broker y gate can-i-deploy.

## Log

- L1: Task scaffolded for slug "base-microservicios-kafka": Base de microservicios, Kafka y contratos.
