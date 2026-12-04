# Task: Microservicio Identity

Slug: servicio-identity
Status: active
Date: 2026-12-04

## Context

Separar autenticación/autorización de staff y customers por tenant en un servicio independiente con PostgreSQL privado, email único dentro del tenant para customer y APIs/eventos con contratos Pact.

## Specs

S1. Microservicio Identity: Separar autenticación/autorización de staff y customers por tenant en un servicio independiente con PostgreSQL privado, email único dentro del tenant para customer y APIs/eventos con contratos Pact.

## Tasks

- [ ] T1: Implementación del work item
- [ ] T1: Crear servicio y base privada; definir migración segura y reversible desde identidades legacy.
- [ ] T2: Implementar login/registro customer con unicidad de email por tenant y aislamiento de cuentas.
- [ ] T3: Integrar identidad staff y customer con scopes/permisos separados, tokens/sesiones revocables y endpoints de verificación.
- [ ] T4: Definir/publicar Pact HTTP y eventos mínimos; probar tenant, throttling, anti-enumeración y migración de datos.

## Log

- L1: Task scaffolded for slug "servicio-identity": Microservicio Identity.
