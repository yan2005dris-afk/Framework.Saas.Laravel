# Task: Microservicio Catalog

Slug: servicio-catalog
Status: active
Date: 2026-12-04

## Context

Poseer categorías, productos, modificadores, precios y disponibilidad publicada; exponer menú público y emitir cambios versionados, con base PostgreSQL privada.

## Specs

S1. Microservicio Catalog: Poseer categorías, productos, modificadores, precios y disponibilidad publicada; exponer menú público y emitir cambios versionados, con base PostgreSQL privada.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear servicio, PostgreSQL privada y migraciones para categorías, productos y modificadores.
- [ ] T2: Implementar catálogo/precios/disponibilidad publicados y API pública de menú por tenant/sucursal.
- [ ] T3: Implementar APIs staff autorizadas para cambios de catálogo y emitir eventos de catálogo con outbox.
- [ ] T4: Publicar/verificar Pact del BFF y consumidores; asegurar snapshot de precio en consumidores sin autoridad del browser.

## Log

- L1: Task scaffolded for slug "servicio-catalog": Microservicio Catalog.
