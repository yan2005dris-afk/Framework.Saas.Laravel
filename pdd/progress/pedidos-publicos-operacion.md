# Plan: Pedidos web públicos y operación por caja/cocina

Status: progress

## 1. Descripción y alcance
Work unit derivado del plan aprobado operaciones-restaurante-multitenant. Implementa S2 y el flujo operativo S3 para catálogo público por subdominio, checkout de invitado y gestión de pedidos por cashier/kitchen.

Tamaño estimado: L (~500-800 líneas).
Estrategia de entrega: Stacked PRs / Work Unit: entregar este PR de hasta 600 líneas hacia develop, basado en origin/develop que ya contiene PR1. Si la entrega excede 600 líneas, detenerse y proponer división sin ampliar el alcance.

## 2. Dependencias previas
- pdd/progress/operaciones-restaurante-multitenant.md S2-S3-S5
- PR1 mergeado en develop: 6850798
- src/apps/restaurant-web/app/Models/Order.php
- src/apps/restaurant-web/app/Services/OrderWorkflow.php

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
- `src/apps/restaurant-web/app/Http/Controllers/OrderController.php`
- `src/apps/restaurant-web/app/Models/Order.php`, `src/apps/restaurant-web/app/Policies/OrderPolicy.php`, `src/apps/restaurant-web/app/Services/OrderWorkflow.php`
- `src/apps/restaurant-web/routes/web.php` y `src/apps/restaurant-web/resources/views/orders/{index,show,board,public-catalog}.blade.php`
- `src/apps/restaurant-web/database/migrations/2026_12_04_100003_update_order_statuses.php`
- `src/apps/restaurant-web/tests/Feature/OrderTest.php` y `src/apps/restaurant-web/tests/Feature/RoleAuthorizationTest.php`

## Evidencia de implementación
- Checkout público resuelto por tenant, muestra productos activos, ignora `tenant_id`/precio/total del cliente, valida referencias y cantidades, bloquea productos y reserva stock dentro de una transacción. `inventory_reserved` distingue pedidos nuevos y estados legacy que ya descontaron; cancelar repone solo reservas reales y completed/cancelled son terminales.
- Caja/cocina tienen vistas protegidas por roles; cocina solo avanza preparación y caja puede completar/cancelar. La migración actualiza los estados legacy `confirmed`/`shipped` y conserva el CHECK PostgreSQL.
- No se añadió actor de transición: búsquedas del esquema PHP no encontraron `created_by`, `updated_by`, `actor_id` ni tabla de eventos/auditoría, por lo que el esquema actual no ofrece dónde registrarlo.
- Checkpoint: pendiente de revisión humana; no se ejecutó revisión automática.

### Verificación
Cada salida está capturada en esta evidencia; las ejecuciones locales no producen permalink CI.

| Specs | Requerido | Comando / job exacto | Estado | Código / resultado observado | Enlace a salida |
|---|---|---|---|---|---|
| T2 S1, S2; padre S5 | Sí | `docker run --rm -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= --mount type=bind,source=/dev/null,target=/var/www/html/.env,readonly -v "$PWD/src:/var/www/html" -w /var/www/html frameworksaaslaravel-app php artisan test --compact` (SQLite en memoria) | passed | exit 0; 42 passed, 189 aserciones; 2.14 s | Salida inline arriba; sin permalink CI |
| T2 S1, S2; padre S5 | Sí | `docker run --rm --network pdd-t2-pgcheck-17963926 -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= -e DB_CONNECTION=pgsql -e DB_HOST=pdd-t2-pgcheck-db-17963926 -e DB_PORT=5432 -e DB_DATABASE=saas_t2_test -e DB_USERNAME=saas -e DB_PASSWORD=t2-ephemeral -e DB_URL= --mount type=bind,source=/dev/null,target=/var/www/html/.env,readonly -v "$PWD/src:/var/www/html" -w /var/www/html frameworksaaslaravel-app php artisan test --compact` (PostgreSQL 16 efímero en tmpfs) | passed | exit 0; 42 passed, 189 aserciones; 3.21 s; contenedor/red eliminados tras ejecutar | Salida inline arriba; sin permalink CI |
| T2 S1, S2; padre S5 | Sí | `git diff --check` | passed | exit 0; sin errores de whitespace | Salida inline arriba; sin permalink CI |
| T2 S1, S2 | Sí | Rojo de regresión antes del cambio | not_run | No se ejecutó una suite baseline antes de implementar; la primera ejecución registrada fue posterior | No hay salida |
| T2 S1; padre S5 | Sí | Stress de dos checkouts concurrentes sobre la misma última unidad | not_run | No se ejecutó prueba paralela; los Feature tests ejercitan stock y locks secuencialmente en SQLite y PostgreSQL | No hay salida |
