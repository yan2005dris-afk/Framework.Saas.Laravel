# Plan: Rediseño de interfaz y dominio de restaurante

Status: review

## 1. Descripción y alcance

Reemplazar las funciones heredadas de proyectos/tareas y CRM genérico por una experiencia coherente con un SaaS de restaurantes. Los compradores se representan como `Customer` vinculado a sus pedidos, sin una pantalla de CRM. Rediseñar navegación, dashboard, entrada pública y pantallas operativas en el stack existente Laravel + Blade/Livewire/Alpine + Vite.

No se reescribirá la aplicación como React ni se cambiarán las reglas comerciales de pedidos, inventario, reservas o roles salvo donde el contrato `Contact → Customer` lo requiera. No se implementará billing SaaS en esta tarea.

Tamaño estimado: XL (múltiples flujos y migración de dominio).

Estrategia de entrega: **Stacked PRs / Work Units** basadas en `develop` actual `5dae336` (que ya incluye pedidos T2). Cada PR tendrá un resultado verificable y un diff de máximo 600 líneas contra su base inmediata. Si una unidad sobrepasa el límite, se dividirá antes de publicar.

- **PR1 / T1a — Retiro de proyectos/tareas:** eliminar rutas, controladores, modelos, vistas, componentes Livewire, relaciones, seeders y UI; retirar las tablas legacy con migración hacia delante. Mantener intacto el modelo de contacto usado por pedidos.
- **PR2 / T1b — Retiro del CRM de contactos:** quitar rutas/controladores/vistas/Livewire y datos demo del CRM; conservar temporalmente `Contact` solo como dato de pedido hasta T2. Retirar del dashboard/nav cualquier acceso legacy.
- **PR3 / T2 — Cliente de pedido:** migrar `contacts`/`orders.contact_id` a `customers`/`orders.customer_id`; migrar una vez cada contacto existente conservando tenant, nombre, email y teléfono e historial de pedidos; retirar `company`/`notes` y el nombre de dominio `Contact`. No crear CRUD independiente de clientes.
- **PR4a / T3a — Shell y dashboard:** aplicar el sistema visual aprobado al layout autenticado, navegación por rol y dashboard de operaciones.
- **PR4b / T3b — Entrada pública y auth:** rediseñar la landing de tenant, catálogo público y formularios de acceso/registro.
- **PR5a / T4a — Operación de pedidos:** rediseñar checkout, tableros de caja/cocina, lista y detalle; conservar las políticas, validaciones y estados existentes.
- **PR5b / T4b — Productos y personal:** rediseñar administración de productos y personal para escritorio y móvil; conservar permisos y contratos.
- **PR6 / T5 — Reservas:** incorporar la navegación, disponibilidad y administración de reservas después de que el backend de reservas esté integrado en `develop`; conservar la autoridad del servidor al elegir mesas.

Dirección visual aprobada para T3–T5: **“Etiquetas de lote del mercado”** (Impeccable, elección del usuario, 2026-12-04), camino code-led. La composición de `.impeccable/mocks/decision/model-pick.html` queda como referencia para la primera vista. `DESIGN.md` y `.impeccable/surfaces/restaurant-operations.md` fijan paleta, jerarquía, interacción de estado y adaptación responsive; revisar el riesgo de que las bandas de color parezcan empaques y mantener controles web familiares.

PR #9 contiene el producto, el plan aprobado y la dirección visual. PR #10 implementa T1a; PR #11 implementa T1b y elimina el CRM mientras conserva el registro de comprador que los pedidos aún requieren. PR #12 implementa T2 con `Customer`/`customer_id` y actualiza las órdenes. PR #8 sincroniza PRD/SRS/contratos con Customer. `CustomerMigrationTest` comprueba identidad, datos del comprador, tenant y vínculo del pedido usando una base efímera; la suite completa pasó con 41 pruebas y 183 aserciones.

T1a y T1b son entregas apiladas separadas para respetar el máximo de 600 líneas por PR. Ambas se apoyan en la base de pedidos actual; T2 migra los datos de comprador después de retirar el CRM. T3a/T3b y T4a/T4b también se publican como PRs pequeños apilados. T3 fija la dirección visual antes de su código; T4/T5 heredan el sistema visual. Si el trabajo de reservas no está integrado, T5 espera sin añadir enlaces rotos. PR #13 implementa T3a sobre PR #12; T3b continúa desde ese shell.

## 2. Dependencias previas

- `develop` en `5dae336`; incluye T2 pedidos públicos/caja/cocina.
- `src/apps/restaurant-web/app/Models/Contact.php` y `orders.contact_id` sirven actualmente al checkout; no se pueden borrar sin migrar esa relación.
- El subdominio, `TenantManager`, `ResolveTenant`, `BelongsToTenant` y roles `owner`/`cashier`/`kitchen` siguen siendo contratos obligatorios.
- `docs/product/PRD.md`, `docs/product/SRS.md` y `docs/architecture/laravel-contracts.md` están en el PR documental #8; coordinar sus referencias/modelo Customer al integrarlo.
- El backend de reservas aún debe integrarse; T5 depende de esa entrega y de la disponibilidad de sus rutas/modelos.
- No existe marca/logo que preservar. La dirección visual se decidirá con el usuario antes de sustituir la identidad visual.

## 3. Specs numeradas

- **S1 — Retirar proyectos/tareas y CRM:** eliminar de la experiencia y del runtime los recursos de proyectos/tareas; eliminar el CRUD genérico `/contacts` y `ContactController`/vistas/Livewire. Quitar de dashboard, navegación desktop/móvil, landing y seeders sus referencias. El dominio Customer queda reservado para pedidos.
- **S2 — Migrar compradores a Customer:** el modelo destino contiene `tenant_id`, `name`, `email`, `phone` y relaciones `orders()`. La migración conserva los datos de comprador asociados a todos los pedidos y la relación tenant; cambia la FK del pedido a `customer_id`; no persiste campos CRM (`company`, `notes`) ni expone un directorio independiente.
- **S3 — Retirar esquema legacy de proyecto/tarea:** una migración posterior elimina `tasks` y `projects` tras retirar dependencias. Esto borra los datos existentes de esos módulos. Preservar el historial de migraciones y verificar la limpieza en una base efímera; no ejecutar comandos destructivos contra la base persistente local.
- **S4 — Reemplazar dashboard/nav heredados:** el menú presenta solo secciones de restaurante y respeta permisos por rol. El dashboard prioriza pedidos recientes/pendientes y acciones útiles; no muestra métricas de projects, tasks ni CRM. La composición y dirección visual se aprueban con Impeccable antes del primer cambio de apariencia.
- **S5 — Rediseñar la operación:** actualizar las vistas públicas y autenticadas del restaurante con jerarquía clara para menú, pedidos, productos, reservas cuando existan y personal. Mantener rutas/acciones de backend y estados; las pantallas no calculan precios, permisos, stock o disponibilidad.
- **S6 — Responsive y accesibilidad:** cubrir 320 px, 200 % de zoom, teclado, nombres accesibles, foco visible, errores ligados a campos y `prefers-reduced-motion`; preservar semántica de links y botones nativos.
- **S7 — Trazabilidad:** actualizar PRD/SRS/contratos al término de la migración de Customer; cada PR registra base/diff exactos, capturas o interacción revisada y limitaciones de verificación.

## 4. Contrato de entrada

- El tenant proviene únicamente del host/subdominio resuelto por middleware; ninguna pantalla ni request lo elige mediante un campo manipulable.
- Pedidos conservan la entrada actual de productos/cantidades y datos de comprador; backend resuelve precio y stock.
- Las rutas de operaciones requieren usuario autenticado y roles dentro del tenant.
- El frontend server-rendered usa Blade/Livewire/Alpine; Vite compila estilos y JavaScript.
- No asumir nombre de marca, logo, fotos, clientes, precios o métricas que no existen.

## 5. Contrato de salida

- Sin rutas, enlaces, controladores ni vistas de proyectos/tareas o CRM de contactos.
- Un `Customer` tenant-scoped vinculado a órdenes, con historial preservado y sin CRUD CRM.
- Migraciones que mueven la relación de órdenes sin perder pedido ni tenant; eliminación explícita de tablas legacy de proyectos/tareas.
- Shell, dashboard y vistas operativas para restaurante con identidad visual aprobada, roles existentes y estados vacíos/errores/success.
- Documentación de producto y contratos consistente con los modelos y rutas reales.
- PRs apilados, cada uno <=600 líneas contra la base real, sin commits a `develop`.

## 6. Seguridad y resiliencia

- Mantener policies/Gates de personal, productos, pedidos y reservas; quitar un enlace no sustituye autorización del backend.
- Migrar Customer y pedidos bajo constraints tenant-scoped; rechazar asociaciones entre tenants.
- No permitir borrado de cliente con pedido histórico sin una política explícita; proteger historial de órdenes y sus snapshots de precio.
- La migración de `Contact` debe conservar comprador y pedido; validar conteos/FKs en una copia efímera antes de integrarla.
- La migración de projects/tasks elimina datos de esas tablas. Requiere aprobación de este plan y debe ejecutarse solo en bases de prueba aisladas durante la implementación. Antes de aplicarla fuera de desarrollo, realizar backup verificable; nunca ejecutar `migrate:fresh` contra la base local persistente.
- No modificar ni reescribir migraciones históricas ya aplicadas; añadir migraciones hacia delante con `down()` honesto sobre restaurabilidad.
- Mantener CSRF, validación Laravel, escape Blade y rate limiting de endpoints públicos.
- Verificar el resultado visual mediante la app renderizada; no afirmar contraste/responsive/accesibilidad sin observación correspondiente.

### Destructive Testing Plan

Usar únicamente PostgreSQL efímero o una copia desechable para aplicar las migraciones, comparar conteos de pedidos/clientes antes/después y confirmar que el esquema nuevo cumple las FKs. La limpieza de projects/tasks debe mostrar la destrucción esperada en esa base aislada. No borrar, resetear ni migrar destructivamente el PostgreSQL persistente local.

## 7. Archivos afectados

- `src/apps/restaurant-web/routes/web.php`
- `src/apps/restaurant-web/app/Http/Controllers/DashboardController.php`, `ProjectController.php`, `TaskController.php`, `ContactController.php`, `OrderController.php`, `ReservationController.php` (cuando esté integrada)
- `src/apps/restaurant-web/app/Models/Project.php`, `Task.php`, `Contact.php`, nuevo `Customer.php`, `Tenant.php`, `Order.php`, `OrderItem.php`
- `src/apps/restaurant-web/app/Policies/**` y middleware solo si la navegación/contrato necesita ajuste; conservar permisos actuales
- `src/apps/restaurant-web/database/migrations/**` para retirar tablas legacy y migrar contactos/pedidos a Customer
- `src/apps/restaurant-web/database/seeders/DatabaseSeeder.php` y factories/tests existentes que nombren Projects/Tasks/Contacts
- `src/apps/restaurant-web/resources/views/layouts/**`, `dashboard.blade.php`, `welcome.blade.php`, `projects/**`, `contacts/**`, `livewire/task-list.blade.php`, `orders/**`, `products/**`, `staff/**`, `reservations/**`
- `src/apps/restaurant-web/resources/css/app.css`, `src/apps/restaurant-web/resources/js/**`, `src/apps/restaurant-web/vite.config.js` solo si la dirección visual lo requiere
- `PRODUCT.md`, `DESIGN.md`, `.impeccable/surfaces/**` y documentos `docs/product/**`/`docs/architecture/**` en sus work units
- `pdd/tasks/interfaz-restaurante.md`, `pdd/plan/interfaz-restaurante.md` y evidencia de `pdd/progress/` tras aprobación

## T5 — Implementación y verificación

La pantalla autenticada de reservas muestra tarjetas en móvil y mantiene la tabla en escritorio. Los cambios de estado inválidos ofrecen recuperación; errores y foco se conectan a los campos correspondientes en solicitud pública y alta de mesas. Verificación: suite completa con SQLite efímera (48 passed, 1 skipped, 232 assertions), compilación Vite y captura de navegador a 320 px sin desbordamiento; captura de escritorio revisada. La vista equivalente a 200 % se comprobó con viewport reducido a 720 px, no con el control de zoom real del navegador.
