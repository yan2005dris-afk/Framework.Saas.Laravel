# Task: Microservicio Accounting

Slug: servicio-accounting
Status: active
Date: 2026-12-04

## Context

Poseer pagos registrados, plan de cuentas, asientos balanceados e inmutables, cierres y reportes tenant-scoped; consumir hechos financieros idempotentes; Ecuador requiere validación legal externa.

## Specs

S1. Microservicio Accounting: Poseer pagos registrados, plan de cuentas, asientos balanceados e inmutables, cierres y reportes tenant-scoped; consumir hechos financieros idempotentes; Ecuador requiere validación legal externa.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Definir contrato de hechos financieros con Ordering y políticas contables/config regional; confirmar alcance Ecuador con asesor/fuentes oficiales.
- [ ] T2: Crear DB privada y ledger doble partida con asientos balanceados inmutables, reversos e idempotencia.
- [ ] T3: Implementar registro de pagos/manual cash y permisos; consumir eventos financieros con inbox/outbox.
- [ ] T4: Implementar cierre por timezone tenant y reportes diarios; verificar Pact y reconciliación.

## Log

- L1: Task scaffolded for slug "servicio-accounting": Microservicio Accounting.
