# Task: Módulo SaaS multitenant para procesamiento de pedidos

Slug: procesamiento-pedidos
Status: review
Date: 2026-12-04

## Context

Extender el SaaS Laravel existente con un flujo backend de pedidos para organizaciones (tenants). Alcance inicial: catálogo básico de productos con stock, creación de pedidos y líneas asociadas a un contacto, cálculo de total en servidor, estados del pedido y aislamiento estricto por tenant usando Eloquent. Usar Artisan para generar modelos, migraciones, controladores y solicitudes base; ajustar manualmente solo reglas de negocio y relaciones necesarias. Excluir pagos reales, integraciones externas y microservicio Python. Priorizar transacciones al confirmar pedidos, validación de stock, consultas eficientes, paginación e índices; medir latencia antes de incorporar caché o colas.

## Specs

S1. Catálogo multitenant: productos con nombre, precio no negativo, inventario no negativo y estado activo; consultas y cambios limitados al tenant autenticado.
S2. Creación de pedidos: formulario autenticado recibe contacto y líneas `{producto_id, cantidad}`. Backend valida pertenencia al tenant, lee precio de producto y calcula subtotal/total; no acepta precios ni total del navegador. Pedido nuevo inicia `pending`.
S3. Confirmación e inventario: solo se confirma desde `pending`. En una transacción, bloquear inventario de las líneas, comprobar disponibilidad, descontar todo el stock y guardar transición; falta de stock revierte el proceso. Reintento de confirmación no descuenta dos veces.
S4. Estados: `pending -> confirmed -> preparing -> shipped`; cancelación permitida desde `pending`, `confirmed` o `preparing`. Cancelar un pedido confirmado/en preparación devuelve inventario una sola vez. No se permiten otras transiciones.
S5. Consulta: listados paginados de pedidos con filtros opcionales por estado y fecha, y detalle con contacto y líneas cargados eficientemente.
S6. Comunicación web: mantener Laravel MVC/Blade y sesión autenticada. Formularios POST/PATCH responden con redirect, mensajes de éxito/error y errores de validación estándar de Laravel. No crear API JSON en esta entrega.
S7. No incluye pagos, facturación, integración de envíos ni servicio Python.

## Tasks

- [x] T1: Crear modelos, migraciones, request y controladores conforme a las convenciones Laravel. Los archivos se implementaron directamente en lugar de generarse con Artisan.
- [x] T2: Implementar reglas de catálogo, pedido, estados y transacciones de inventario.
- [x] T3: Conectar rutas y vistas Blade, con listados paginados y filtros.
- [x] T4: Registrar evidencia disponible y actualizar documentación del proyecto.

## Log

- L1: Task scaffolded for slug "procesamiento-pedidos": Módulo SaaS multitenant para procesamiento de pedidos.
- L2: Implementación en `feature/procesamiento-pedidos`; migraciones PostgreSQL y pruebas Feature del módulo verificadas. Evidencia abajo.

## Evidence

- `php artisan test --filter=OrderTest`: **7 passed, 38 assertions** (SQLite Feature tests).
- `vendor/bin/pint --test` over the 20 changed PHP files: **PASS**.
- `php artisan test`: **34 passed, 114 assertions**.
- Registration coverage now verifies organization creation, tenant assignment, guest session, and redirect to the new tenant's login URL.
- `php artisan migrate --force` on a newly created PostgreSQL database `framework_migration_verify`: all 11 migrations completed, including the three order/catalog migrations and composite foreign keys.
- Concurrent PostgreSQL check: two independent application processes attempted to confirm orders for 8 units each against stock 10. One order became `confirmed`, the other remained `pending` with insufficient-stock validation, and stock ended at 2.
- Paginated-query check on 500 PostgreSQL orders: page size 15, total 500, 3 SQL queries (count, orders, eager-loaded contacts), **12.35 ms** measured inside the temporary Docker container. This is a local sample measurement, not a production latency target.
- `git diff --check`: no whitespace errors.
- Artisan `make:*` scaffolding commands were not run; the files were authored directly and verified against Laravel conventions.

## Review

Reviewed tenant scope, per-request context cleanup, request validation, price capture, transition rules, inventory lock ordering, PostgreSQL constraints, and eager-loaded list/detail queries. No review finding blocks the stated behavior.
