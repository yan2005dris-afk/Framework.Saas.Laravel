# Task: Microservicio Restaurant Profile

Slug: servicio-restaurant-profile
Status: active
Date: 2026-12-04

## Context

Extraer ownership de tenants, sucursales, país/zona horaria/moneda/locale, mesas, QR y políticas de delivery a un deployable Laravel/PHP con PostgreSQL privado y APIs/eventos versionados.

## Specs

S1. Microservicio Restaurant Profile: Extraer ownership de tenants, sucursales, país/zona horaria/moneda/locale, mesas, QR y políticas de delivery a un deployable Laravel/PHP con PostgreSQL privado y APIs/eventos versionados.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear deployable Laravel/PHP, PostgreSQL privada, migraciones, health checks y pruebas de aislamiento tenant.
- [ ] T2: Implementar tenant/sucursal y configuración ISO country, IANA timezone, currency y locale.
- [ ] T3: Implementar mesas y QR opacos revocables, resolviendo servidor→tenant/mesa sin confiar en IDs del cliente.
- [ ] T4: Implementar configuración delivery y publicar APIs/eventos versionados con Pact; conectar el BFF por contrato.

## Log

- L1: Task scaffolded for slug "servicio-restaurant-profile": Microservicio Restaurant Profile.
