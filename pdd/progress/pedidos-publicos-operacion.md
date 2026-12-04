# Plan: Pedidos web públicos y operación por caja/cocina

Status: progress

## 1. Descripción y alcance
Work unit derivado del plan aprobado operaciones-restaurante-multitenant. Implementa S2 y el flujo operativo S3 para catálogo público por subdominio, checkout de invitado y gestión de pedidos por cashier/kitchen.

Tamaño estimado: L (~500-800 líneas).
Estrategia de entrega: Stacked PRs / Work Unit: entregar este PR de hasta 600 líneas hacia develop, basado en origin/develop que ya contiene PR1. Si la entrega excede 600 líneas, detenerse y proponer división sin ampliar el alcance.

## 2. Dependencias previas
- pdd/progress/operaciones-restaurante-multitenant.md S2-S3-S5
- PR1 mergeado en develop: 6850798
- src/app/Models/Order.php
- src/app/Services/OrderWorkflow.php

## 3. Specs numeradas
- **S1**: Checkout público tenant-scoped — Publicar solo productos activos del tenant actual; permitir checkout invitado; calcular tenant, precios y total en servidor; ignorar valores manipulables del cliente y evitar sobreventa/doble descuento mediante transacciones y bloqueos.
- **S2**: Operación de pedidos — Añadir vistas para cashier y kitchen con permisos T1; permitir transiciones pending/preparing/ready/completed y cancelación según reglas; validar aislamiento de tenant y registrar actor cuando el esquema actual lo permita.

## 4. Contrato de entrada
Las peticiones públicas se resuelven por subdominio tenant. El cliente envía cantidades y datos de contacto, nunca valores autoritativos de tenant/precio/total. Las operaciones internas requieren rol autorizado del tenant.

## 5. Contrato de salida
Catálogo público y checkout transaccional de invitado, más flujos cashier/kitchen de pedidos coherentes con los roles T1; pruebas Feature y evidencia PDD.

## 6. Seguridad y resiliencia
No confiar en IDs, precios o totales del navegador; validar referencias dentro del tenant; transacciones/bloqueos para evitar sobreventa; limitar entradas públicas; no introducir pagos reales; no tocar la BD local.
- Destructive Testing Plan:
  Usar SQLite de pruebas o base efímera para pruebas. No resetear, borrar ni migrar destructivamente la base PostgreSQL local.

## 7. Archivos afectados
- Ninguno
