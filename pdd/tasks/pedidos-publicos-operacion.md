# Task: Pedidos web públicos y operación por caja/cocina

Slug: pedidos-publicos-operacion
Status: active
Date: 2026-12-04

## Context

Work unit derivado del plan aprobado operaciones-restaurante-multitenant. Implementa S2 y el flujo operativo S3 para catálogo público por subdominio, checkout de invitado y gestión de pedidos por cashier/kitchen.

## Specs

S1. Checkout público tenant-scoped: Publicar solo productos activos del tenant actual; permitir checkout invitado; calcular tenant, precios y total en servidor; ignorar valores manipulables del cliente y evitar sobreventa/doble descuento mediante transacciones y bloqueos.
S2. Operación de pedidos: Añadir vistas para cashier y kitchen con permisos T1; permitir transiciones pending/preparing/ready/completed y cancelación según reglas; validar aislamiento de tenant y registrar actor cuando el esquema actual lo permita.

## Tasks

- [ ] T1: Implementar pedidos online y caja/cocina: Crear cambios y pruebas Feature de catálogo público, checkout, integridad de precios/inventario, permisos y transiciones. Usa Blade/Livewire/Alpine existente, no pagos reales ni frontend React/Vue. Toma AnomaliPOS como referencia de patrones sin copiar módulos enteros.

## Log

- L1: Task scaffolded for slug "pedidos-publicos-operacion": Pedidos web públicos y operación por caja/cocina.
