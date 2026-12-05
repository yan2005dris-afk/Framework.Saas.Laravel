# Plan: Pedidos en línea y reservas de mesas para el SaaS multitenant

Status: progress

## 1. Descripción y alcance
Evolucionar el SaaS Laravel existente hacia una plataforma multitenant para restaurantes con pedidos públicos en línea y reservas de mesas, conservando PostgreSQL y la interfaz Laravel Blade/Livewire/Alpine actual. Usar los repositorios de referencia solo para extraer patrones verificables: AnomaliPOS (MIT, commit 2fd596d) para flujo de caja/cocina y SmartBooking (MIT, commit e7bc604) para disponibilidad y prevención de conflictos. No copiar módulos completos ni incorporar el frontend React/Vue de esas referencias.

Tamaño estimado: XL (~900-1500 líneas).
Estrategia de entrega: Stacked PRs / descomposición por Work Units. PR1 permisos y roles por tenant hacia develop; PR2 pedidos públicos/caja/cocina basado en PR1; PR3 reservas de mesas basado en PR1. Cada PR debe tener hasta 600 líneas. Tras aprobar PR1, delegar PR2 y PR3 en worktrees separados para implementación paralela, luego integrar y revisar contra el mismo contrato de tenant/roles.

## 2. Dependencias previas
- develop actualizado: Laravel 13, PostgreSQL 16, Vite, Blade, Livewire y Alpine
- módulo existente de productos y pedidos en src/apps/restaurant-web/app/Models/Product.php, Order.php y src/apps/restaurant-web/app/Http/Controllers/OrderController.php
- TenantManager, ResolveTenant y el scope BelongsToTenant existentes
- referencias locales fuera del repositorio: /tmp/template/AnomaliPOS (MIT, 2fd596d) y /tmp/template/SmartBooking (MIT, e7bc604)

## 3. Specs numeradas
- **S1**: Roles y autorización por tenant — Introducir una base de autorización tenant-scoped para owner, cashier y kitchen. El owner que registra la organización conserva propiedad; solo owner administra personal y catálogo; cashier opera pedidos; kitchen consulta y actualiza estados de preparación. Las rutas y consultas deben denegar acciones de otros roles y datos de otros tenants.
- **S2**: Catálogo y pedidos públicos en línea — En el subdominio de cada tenant, publicar un catálogo de productos activos y permitir checkout de invitado con datos de contacto y cantidades. El servidor resuelve tenant, precios y total; ningún tenant_id, precio o total enviado por el navegador es autoridad. Mantener las transacciones de inventario y el flujo existente sin sobreventa ni descuentos repetidos.
- **S3**: Operación de pedidos por caja y cocina — Ofrecer vistas para que cashier gestione pedidos recibidos y kitchen procese sus líneas. Definir y validar transiciones desde recibido/pending hasta preparing, ready y completed, con cancelación permitida según estado; registrar quién ejecutó una transición. No introducir pagos reales en esta entrega.
- **S4**: Reservas de mesas sin doble asignación — Permitir consultar disponibilidad y crear reservas públicas en el subdominio del restaurante para fecha, duración, número de comensales y mesa/capacidad. Excluir intervalos solapados, operar en transacción con bloqueo de la mesa y proporcionar al tenant un listado para confirmar, cancelar o completar reservas.
- **S5**: Aislamiento, abuso y evidencia — Validar aislamiento entre tenants y autorización por rol en endpoints y route model binding; limitar entradas y solicitudes públicas; cubrir precios/inventario, transiciones y concurrencia de reservas con pruebas Feature. Respetar avisos y copyright MIT en cualquier fragmento de código reutilizado.

## 4. Contrato de entrada
Las peticiones web se resuelven desde el subdominio del tenant. El catálogo y checkout público no requieren inicio de sesión; la operación interna sí requiere usuario autenticado con rol dentro de ese tenant. Reservas son para mesas de restaurante, no citas de servicios genéricos.

## 5. Contrato de salida
Una aplicación de restaurante multitenant con permisos owner/cashier/kitchen, pedidos online de invitados operables en caja/cocina y reservas de mesa con disponibilidad sin solapamientos. Entregas separadas y verificables por PR; interfaz compatible con Blade/Livewire/Alpine existente.

## 6. Seguridad y resiliencia
Fail closed si falta tenant/rol; no confiar en IDs/tenant/precios enviados por cliente; validar relaciones dentro del tenant; guardar importes con precisión decimal/centavos; proteger stock y mesa con transacciones/bloqueos; limitar abuso de rutas públicas; respetar licencia MIT y conservar avisos de copyright en código copiado.
- Destructive Testing Plan:
  No resetear ni borrar datos locales; usar base de pruebas aislada para pruebas de flujo y concurrencia; no ejecutar migraciones destructivas sobre el volumen PostgreSQL del usuario.

## 7. Archivos afectados
- `src/apps/restaurant-web/app/Models/User.php y migraciones/seeders para roles por tenant`
- `src/apps/restaurant-web/app/Http/Middleware y políticas para autorización`
- `src/apps/restaurant-web/app/Models/Product.php, Order.php y modelos de reserva/mesa`
- `src/apps/restaurant-web/app/Http/Controllers/OrderController.php y controladores de checkout/reservas`
- `src/apps/restaurant-web/routes/web.php y rutas por flujo público/operativo`
- `src/apps/restaurant-web/resources/views/orders/** y vistas Blade/Livewire de checkout/caja/cocina/reservas`
- `src/apps/restaurant-web/database/migrations/** para mesas, reservas y rol`
- `src/apps/restaurant-web/tests/Feature/** para aislamiento, roles, pedidos y conflictos de reserva`
