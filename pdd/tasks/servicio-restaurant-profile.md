# Task: Microservicio Restaurant Profile

Slug: servicio-restaurant-profile
Status: active
Date: 2026-12-04

## Context

Extraer ownership de tenants, sucursales, país/zona horaria/moneda/locale, mesas, QR y políticas de delivery a un deployable Laravel/PHP con PostgreSQL privado y APIs/eventos versionados.

## Specs

S1. Microservicio Restaurant Profile: Extraer ownership de tenants, sucursales, país/zona horaria/moneda/locale, mesas, QR y políticas de delivery a un deployable Laravel/PHP con PostgreSQL privado y APIs/eventos versionados.

## Tasks

- [x] T1: Crear deployable Laravel/PHP, PostgreSQL privada, migraciones, health checks y pruebas de aislamiento tenant.
- [x] T2: Implementar tenant/sucursal y configuración ISO country, IANA timezone, currency y locale.
- [ ] T3: Implementar mesas y QR opacos revocables, resolviendo servidor→tenant/mesa sin confiar en IDs del cliente.
- [ ] T4: Implementar configuración delivery y publicar APIs/eventos versionados con Pact; conectar el BFF por contrato.

## Log

- L1: Task scaffolded for slug "servicio-restaurant-profile": Microservicio Restaurant Profile.
- L2: Primer corte implementado en `src/services/restaurant-profile/**`: tenant/sucursal, defaults regionales con overrides, lookup conjunto por slugs y base PostgreSQL privada. Mesa/QR, delivery, Pact y escrituras administrativas autenticadas quedan pendientes de sus contratos.
- L3: Verificación local: servicio PHPUnit con SQLite en memoria, 6 tests y 13 assertions; Docker Compose `config --quiet` exitoso; `git diff --check` limpio. Pact HTTP/Identity: `not_run`, pendiente de congelar principal/scopes y añadir el proveedor de identidad.
- L4: T3 se entrega en PRs apilados: primero contrato OpenAPI y persistencia de mesas/hash QR; después verificación JWT de Identity, provisioning, resolución y revocación HTTP.
