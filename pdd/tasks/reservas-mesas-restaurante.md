# Task: Reservas de mesas multitenant

Slug: reservas-mesas-restaurante
Status: active
Date: 2026-12-04

## Context

Work unit derivado del plan aprobado operaciones-restaurante-multitenant. Implementa S4 y los controles S5 para disponibilidad y gestión de reservas de mesa, en paralelo con pedidos públicos.

## Specs

S1. Disponibilidad y creación de reservas: Permitir consultar disponibilidad por fecha, duración y comensales, asignar mesa con capacidad suficiente y crear reservas públicas en el subdominio del tenant. Evitar reservas solapadas concurrentes con transacción y bloqueo.
S2. Gestión interna de reservas: Permitir a personal autorizado listar y gestionar reservas del tenant, incluyendo confirmar/cancelar/completar; mantener aislamiento de tenant, estados validados y pruebas de concurrencia.

## Tasks

- [x] T1a: Crear tablas tenant-scoped, modelos, relaciones y servicio transaccional de disponibilidad/reserva; verificar contención concurrente en PostgreSQL. PR1.
- [x] T1b: Añadir solicitud pública de reserva y alta inicial de mesas con UI accesible, rutas y pruebas Feature. PR2 apilado sobre T1a.
- [x] T1c: Añadir gestión interna de reservas y estados con permisos por rol y tenant; integrar pantalla operativa y probar aislamiento, autorización y transiciones. PR3 apilado sobre T1b.

## Log

- L1: Task scaffolded for slug "reservas-mesas-restaurante": Reservas de mesas multitenant.
- L2: El usuario aprobó dividir el work item en dos PRs apilados para cumplir el límite de 600 líneas: T1a inventario/disponibilidad/reserva pública; T1b gestión interna/estados/UI con permisos.
- L3: Tras medir 842 líneas para la primera entrega, el usuario aprobó el 2026-12-05 dividirla en tres PRs apilados: T1a núcleo de datos/servicio/concurrencia; T1b solicitud pública y alta de mesas/UI; T1c gestión interna/estados/permisos/UI.
- L4: T1a, T1b y T1c implementadas; suite SQLite 48/48 pasadas (1 prueba PostgreSQL específica ejecutada por separado: 1/1). Movido a revisión mediante Pandorx.
