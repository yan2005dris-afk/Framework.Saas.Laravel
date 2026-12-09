# Task: Pedidos en línea y reservas de mesas para el SaaS multitenant

Slug: operaciones-restaurante-multitenant
Status: active
Date: 2026-12-04

## Context

Evolucionar el SaaS Laravel existente hacia una plataforma multitenant para restaurantes con pedidos públicos en línea y reservas de mesas, conservando PostgreSQL y la interfaz Laravel Blade/Livewire/Alpine actual. Usar los repositorios de referencia solo para extraer patrones verificables: AnomaliPOS (MIT, commit 2fd596d) para flujo de caja/cocina y SmartBooking (MIT, commit e7bc604) para disponibilidad y prevención de conflictos. No copiar módulos completos ni incorporar el frontend React/Vue de esas referencias.

## Specs

S1. Roles y autorización por tenant: Introducir una base de autorización tenant-scoped para owner, cashier y kitchen. El owner que registra la organización conserva propiedad; solo owner administra personal y catálogo; cashier opera pedidos; kitchen consulta y actualiza estados de preparación. Las rutas y consultas deben denegar acciones de otros roles y datos de otros tenants.
S2. Catálogo y pedidos públicos en línea: En el subdominio de cada tenant, publicar un catálogo de productos activos y permitir checkout de invitado con datos de contacto y cantidades. El servidor resuelve tenant, precios y total; ningún tenant_id, precio o total enviado por el navegador es autoridad. Mantener las transacciones de inventario y el flujo existente sin sobreventa ni descuentos repetidos.
S3. Operación de pedidos por caja y cocina: Ofrecer vistas para que cashier gestione pedidos recibidos y kitchen procese sus líneas. Definir y validar transiciones desde recibido/pending hasta preparing, ready y completed, con cancelación permitida según estado; registrar quién ejecutó una transición. No introducir pagos reales en esta entrega.
S4. Reservas de mesas sin doble asignación: Permitir consultar disponibilidad y crear reservas públicas en el subdominio del restaurante para fecha, duración, número de comensales y mesa/capacidad. Excluir intervalos solapados, operar en transacción con bloqueo de la mesa y proporcionar al tenant un listado para confirmar, cancelar o completar reservas.
S5. Aislamiento, abuso y evidencia: Validar aislamiento entre tenants y autorización por rol en endpoints y route model binding; limitar entradas y solicitudes públicas; cubrir precios/inventario, transiciones y concurrencia de reservas con pruebas Feature. Respetar avisos y copyright MIT en cualquier fragmento de código reutilizado.

## Tasks

- [x] T1: Contrato de roles y permisos: Implementar primero la base compartida owner/cashier/kitchen, provisión segura de personal y pruebas de autorización tenant-scoped. Entregar PR1 a develop. PR #4 mergeado en develop (6850798).
- [ ] T2: Pedidos web públicos y operación: Sobre el contrato aprobado de T1, implementar catálogo público, checkout invitado y flujos cashier/kitchen. Implementación en worktree independiente y PR apilado sobre PR1.
- [ ] T3: Reservas de mesas: Sobre el contrato aprobado de T1, implementar disponibilidad, prevención transaccional de solapamientos y gestión de reservas. Implementación en worktree independiente y PR apilado sobre PR1; ejecutar en paralelo con T2.
- [ ] T4: Integración y revisión: Integrar los PRs, verificar aislamiento por tenant/rol y las reglas de inventario y disponibilidad, revisar licencias/avisos de código reutilizado, y dejar los PDD en review.

## Log

- L1: Task scaffolded for slug "operaciones-restaurante-multitenant": Pedidos en línea y reservas de mesas para el SaaS multitenant.
- L2: PR1 (T1) revisado manualmente y mergeado como PR #4; T2 y T3 quedan listos para ejecución paralela desde develop.
