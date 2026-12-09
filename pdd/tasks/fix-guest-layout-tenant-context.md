# Task: Fix tenant context in guest layout

Slug: fix-guest-layout-tenant-context
Status: active
Date: 2026-12-05

## Context

El catálogo público `/menu` responde 500 porque la vista `layouts.guest` usa `$tenant` dentro del componente Blade `<x-guest-layout>`, pero las variables de la vista invocadora no se comparten implícitamente con la vista del componente.

## Specs

S1. Pasar explícitamente el tenant actual desde `TenantManager` a la vista del componente `GuestLayout`, permitiendo `null` en el dominio central.
S2. Cubrir `/menu` por subdominio tenant con una prueba de regresión que verifique 200 y el nombre del tenant; conservar el comportamiento de páginas del dominio central.

## Tasks

- [x] T1: Implementar el pase de tenant en `GuestLayout` y cubrirlo con prueba de regresión.

## Log

- L1: Task scaffolded for slug "fix-guest-layout-tenant-context": Fix tenant context in guest layout.
- L2: Causa reproducida en Docker: `GET acme.localhost/menu` falla al renderizar el layout con `Undefined variable $tenant`; `OrderController::publicCatalog()` sí recibe y pasa el tenant a la vista invocadora.
- L3: Plan aprobado por el usuario y movido a `pdd/progress/` mediante `pandorx pdd move`.
- L4: Implementación T1: `GuestLayout` obtiene el tenant desde `TenantManager` y lo pasa a la vista; la prueba de catálogo verifica su presencia en el layout.
- L5: La prueba dirigida y la suite Laravel completa pasaron en Docker con SQLite en memoria; 40 warnings de PHPUnit/Laravel permanecen.
