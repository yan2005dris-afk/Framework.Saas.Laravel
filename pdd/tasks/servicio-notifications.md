# Task: Microservicio Notifications

Slug: servicio-notifications
Status: active
Date: 2026-12-04

## Context

Consumir eventos relevantes y gestionar preferencias, entregas/reintentos de notificaciones sin bloquear pedidos ni duplicar innecesariamente datos de dominio.

## Specs

S1. Microservicio Notifications: Consumir eventos relevantes y gestionar preferencias, entregas/reintentos de notificaciones sin bloquear pedidos ni duplicar innecesariamente datos de dominio.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear worker Laravel/PHP, PostgreSQL privada, preferencias y dedupe key por evento/destinatario/canal.
- [ ] T2: Consumir eventos seleccionados desde Kafka sin bloquear al productor y crear entrega/reintentos.
- [ ] T3: Implementar proveedor desacoplado, opt-out, plantillas y protección de PII.
- [ ] T4: Pact message tests y validar retry/DLQ, métricas y no duplicación.

## Log

- L1: Task scaffolded for slug "servicio-notifications": Microservicio Notifications.
