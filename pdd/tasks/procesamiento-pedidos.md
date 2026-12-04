# Task: Módulo SaaS multitenant para procesamiento de pedidos

Slug: procesamiento-pedidos
Status: active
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

- [ ] T1: Generar modelos, migraciones, request y controlador base con Artisan.
- [ ] T2: Implementar reglas de catálogo, pedido, estados y transacciones de inventario.
- [ ] T3: Conectar rutas y vistas Blade, con listados paginados y filtros.
- [ ] T4: Registrar verificación manual y actualizar documentación del proyecto.

## Log

- L1: Task scaffolded for slug "procesamiento-pedidos": Módulo SaaS multitenant para procesamiento de pedidos.
