# Plan: Módulo SaaS multitenant para procesamiento de pedidos

Status: review

## 1. Descripción y alcance
Extender el SaaS Laravel existente con un flujo backend de pedidos para organizaciones (tenants). Alcance inicial: catálogo básico de productos con stock, creación de pedidos y líneas asociadas a un contacto, cálculo de total en servidor, estados del pedido y aislamiento estricto por tenant usando Eloquent. Usar Artisan para generar modelos, migraciones, controladores y solicitudes base; ajustar manualmente solo reglas de negocio y relaciones necesarias. Excluir pagos reales, integraciones externas y microservicio Python. Priorizar transacciones al confirmar pedidos, validación de stock, consultas eficientes, paginación e índices; medir latencia antes de incorporar caché o colas.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Implementación local por etapas; Artisan genera el esqueleto Laravel y cada etapa se verifica antes de continuar.

## 2. Dependencias previas
- Laravel 13 y PostgreSQL 16 del proyecto actual.
- `Contact` y `BelongsToTenant` existentes; revisar cómo extender el trait a `Product`, `Order` y `OrderItem`.
- La base de datos disponible en Docker para ejecutar migraciones y verificaciones.

## 3. Specs numeradas
- **S1**: Catálogo multitenant de productos con nombre, precio no negativo, inventario no negativo y estado activo.
- **S2**: Crear pedido autenticado con contacto y líneas `{producto_id, cantidad}`; validar tenant, tomar precios desde productos y calcular total en backend; el cliente no controla precio/total. Estado inicial `pending`.
- **S3**: Confirmar solo desde `pending`, en transacción con bloqueo de filas de inventario. Rechazar falta de stock sin cambios parciales. Reintento no duplica descuento.
- **S4**: Transiciones `pending -> confirmed -> preparing -> shipped`; permitir cancelación desde `pending`, `confirmed` y `preparing`. Al cancelar desde `confirmed` o `preparing`, reponer inventario una vez.
- **S5**: Listar pedidos paginados con filtros opcionales por estado y fecha; detalle con relaciones cargadas.
- **S6**: Comunicación Laravel MVC/Blade mediante sesión y formularios POST/PATCH. Responder con redirect, mensajes y errores de validación Laravel. No API JSON en esta entrega.
- **S7**: Sin pagos, facturación, integración de envíos ni servicio Python.

## 4. Contrato de entrada
- Todas las operaciones requieren sesión autenticada y tenant resuelto por el middleware actual.
- Crear producto: `name` requerido (máximo 255), `description` opcional, `price` decimal no negativo, `stock` entero no negativo y `is_active` booleano.
- Crear pedido: `contact_id` requerido; `items` con al menos una fila, cada una con `product_id` y `quantity` entero positivo. No se reciben `unit_price`, `subtotal` ni `total` como entradas confiables.
- Confirmar/cambiar estado/cancelar: identificador del pedido accesible dentro del tenant y estado destino permitido por la máquina de estados.
- Filtros de listado: `status` opcional válido, `from`/`to` fechas opcionales válidas.
- Comandos Artisan iniciales, ejecutados desde `src` (en este proyecto, mediante `docker compose exec -T app php artisan ...`):
  - `make:model Product -m`
  - `make:model Order -m`
  - `make:model OrderItem -m`
  - `make:request StoreOrderRequest`
  - `make:controller OrderController --resource`
- Artisan genera el esqueleto; el agente completa relaciones, campos de migración, validación, políticas de estado y lógica transaccional.

## 5. Contrato de salida
- Crear producto: redirige a catálogo con confirmación; errores de entrada vuelven al formulario con errores Laravel.
- Crear pedido: persiste pedido `pending`, líneas con `unit_price` capturado y total calculado usando precios del servidor; redirige al listado/detalle.
- Confirmar pedido: persiste `confirmed` y descuenta inventario completamente o falla dejando pedido y stock intactos.
- Cancelar pedido: transiciona a `cancelled`; si ya había descontado stock, lo repone exactamente una vez.
- Cambiar a `preparing` o `shipped`: solo transiciones válidas; conservar inventario ya descontado.
- Listados y detalles devuelven vistas Blade paginadas con relaciones necesarias y aislamiento de tenant.
- Criterios observables: migraciones aplicables; tenant ajeno no puede consultar ni modificar registros; totales coinciden con precios capturados; stock correcto tras confirmación/cancelación y sin cambios en fallo; transición inválida rechazada.

## 6. Seguridad y resiliencia
- Aplicar aislamiento por tenant tanto en consulta global como al validar relaciones entrantes; no confiar en IDs enviados por el cliente.
- Limpiar el contexto de tenant al inicio de cada request y fallar de forma cerrada cuando falte tenant; el trait actual omite el filtro global en ese caso.
- Respaldar la pertenencia de contactos, productos, pedidos y líneas con claves foráneas compuestas tenant/id, además de las reglas de aplicación.
- Validar cantidades positivas, precios del lado servidor, unicidad/consistencia referencial y estados permitidos.
- Consolidar líneas repetidas del mismo producto antes de validar/confirmar el stock; limitar cantidad de líneas y magnitudes monetarias para mantener cálculos decimales seguros.
- En confirmación, envolver lecturas de stock y escrituras en transacción y bloquear las filas de productos para evitar sobreventa ante solicitudes concurrentes.
- Evitar doble descuento/reposición: confirmar solo desde `pending`; guardar estado de manera que reintentos y cancelaciones repetidas no muten inventario dos veces.
- Añadir índices para `tenant_id`, claves foráneas y consultas frecuentes por tenant/estado/fecha.
- Verificar latencia en listados con datos de muestra e inspeccionar consultas/N+1. No introducir caché ni colas hasta que una medición identifique un cuello de botella.
- No implementar pagos, integraciones externas ni servicio Python en este alcance.

## 7. Archivos afectados
- `src/app/Models/Product.php`, `Order.php`, `OrderItem.php` (generados con Artisan y ajustados).
- `src/database/migrations/*create_products_table.php`, `*create_orders_table.php`, `*create_order_items_table.php` (generados con Artisan y ajustados).
- `src/app/Http/Requests/StoreOrderRequest.php` y `src/app/Http/Controllers/OrderController.php` (generados con Artisan y ajustados).
- `src/app/Http/Controllers/ProductController.php`, `src/routes/web.php` y vistas Blade de catálogo y pedidos.
- `src/app/Models/Contact.php` y/o `src/app/Models/Tenant.php` para relaciones inversas, si hace falta.
- `src/database/migrations/2026_11_26_132212_create_contacts_table.php` para la clave candidata compuesta requerida por la FK tenant/contact.
- `src/database/seeders/DatabaseSeeder.php` para mantener el contexto explícito al ejecutar `firstOrCreate` fuera de una petición web.
- `src/app/Models/Concerns/BelongsToTenant.php`, `src/app/Tenancy/TenantManager.php` y `src/app/Http/Middleware/ResolveTenant.php` para que el contexto de tenant falle de forma segura y no se filtre entre requests.
- Pruebas Feature para aislamiento, cálculos, stock, estados, relaciones entre tenants y concurrencia básica.
- `requerimientos.md` y `README.md` para documentar el flujo y su ejecución.
