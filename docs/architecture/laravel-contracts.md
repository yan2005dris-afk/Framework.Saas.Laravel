# Contratos Laravel: interfaz, backend y modelo

**Estado:** contrato de referencia para la arquitectura Laravel actual
**Interfaz:** Blade + Livewire + Alpine + Vite
**Persistencia:** Eloquent + PostgreSQL
**API:** web server-rendered; no es una SPA React ni una API REST completa

## 1. Flujo de una petición

```mermaid
flowchart LR
    Browser[Navegador: Blade / Livewire / Alpine] --> Vite[CSS y JS compilados por Vite]
    Browser --> Routes[Rutas web nombradas]
    Routes --> Middleware[Sesión, CSRF, auth, throttle, ResolveTenant]
    Middleware --> Request[Validación de Request / Form Request]
    Request --> Policy[Policy o Gate]
    Policy --> Controller[Controlador HTTP delgado]
    Controller --> Service[Servicio de aplicación / transacción]
    Service --> Model[Eloquent: relaciones y scope tenant]
    Model --> DB[(PostgreSQL)]
    Controller --> View[Blade / componente Livewire]
    View --> Browser
```

## 2. Responsabilidades por capa

| Capa | Responsabilidad | No debe hacer |
|---|---|---|
| Route (`routes/web.php`) | URL, verbo HTTP, middleware y nombre estable | Calcular totales, stock o permisos de negocio |
| Middleware | Autenticación, CSRF, rate limit y resolución del tenant | Confiar en `tenant_id` del formulario |
| Form Request / `$request->validate()` | Formato, campos requeridos, límites y normalización de entrada | Decidir si el usuario puede acceder a un recurso |
| Policy / Gate | Autorizar la acción y comprobar tenant/rol | Mutar registros ni renderizar HTML |
| Controller | Orquestar request → autorización → servicio → response/view | Mantener reglas transaccionales complejas |
| Service | Casos de uso, reglas, locks y transacciones | Leer valores de autoridad desde el navegador |
| Model/trait | Relaciones, casts, fillable y scope global tenant | Ser la única barrera de autorización |
| Blade | Presentar datos autorizados y formularios nombrados | Calcular precio final, inventario o disponibilidad definitiva |
| Livewire | Estado de interacción de la pantalla y llamadas al backend | Evitar revalidación/autorización en cada acción mutante |
| Alpine/JS | Interacción local, estado visual y mejora progresiva | Ser fuente de verdad de tenant, precio, estado o permisos |
| Vite | Construir CSS/JS y servir HMR en desarrollo | Resolver autorización o lógica de dominio |

Controladores típicos: `App\Http\Controllers\OrderController`, `ReservationController`, `ProductController`, `StaffController`. Reglas de flujo: `App\Services\OrderWorkflow`, `ReservationAvailability` y `ReservationWorkflow`. Tenant: `App\Tenancy\TenantManager`, middleware `ResolveTenant` y trait `App\Models\Concerns\BelongsToTenant`.

## 3. Contrato de tenant

1. `ResolveTenant` limpia `TenantManager` al iniciar cada petición.
2. El host/subdominio resuelve el tenant; el dominio central queda sin tenant.
3. Modelos con `BelongsToTenant` filtran por `tenant_id` y asignan el tenant al crear.
4. Los controladores públicos verifican que haya tenant antes de operar.
5. Las policies comparan el tenant del usuario/recurso con `TenantManager::id()`.
6. Las referencias recibidas (`product_id`, `customer_id`, `table_id`) se consultan dentro del tenant; los IDs no son permiso.
7. Trabajos en cola, comandos y seeders deben establecer contexto explícito o usar relaciones tenant-scoped; no reutilizar un singleton con contexto residual.

## 4. Contrato de rutas y requests

Las rutas siguientes representan el objetivo definido por las ramas de pedidos y reservas. La disponibilidad en una instalación depende de que los PR correspondientes estén integrados.

### Público por subdominio

| Verbo y ruta | Nombre | Entrada | Respuesta |
|---|---|---|---|
| `GET /menu` | `orders.public.catalog` | Ninguna; tenant desde host | Vista Blade con productos activos del tenant |
| `POST /checkout` | `orders.public.checkout` | `customer_name`; `customer_email` o `customer_phone`; `items[][product_id, quantity]` | Redirección a menú con estado; errores de validación en sesión |
| `GET /reservations/availability` | `reservations.availability` | `date: Y-m-d`, `time: H:i`, `duration`, `party_size` | Vista HTML o JSON `{"available": boolean}` cuando se solicita JSON |
| `POST /reservations` | `reservations.store` | Fecha/hora/duración/comensales + `guest_name`, `guest_phone`, `guest_email?` | HTML: redirección; JSON: `201 {message, id}` |

Reglas del checkout: el navegador no envía autoridad sobre `tenant_id`, precio, subtotal ni total. El backend crea el `Customer` asociado al pedido, vuelve a leer productos del tenant, bloquea filas, calcula importes, verifica stock y confirma pedido/líneas/reserva en una transacción. No hay CRUD independiente de clientes. Ruta limitada por tasa.

Reglas de disponibilidad: la disponibilidad consultada es informativa; `POST` vuelve a seleccionar y bloquear mesa en transacción. Respuestas públicas no deben revelar mesas o reservas ajenas.

### Operación autenticada

| Verbo y ruta | Nombre | Permiso esperado | Resultado |
|---|---|---|---|
| `GET /cashier/orders` | `orders.cashier` | `owner`, `cashier` | Tablero de caja |
| `GET /kitchen/orders` | `orders.kitchen` | `owner`, `kitchen` | Tablero de cocina |
| `GET /orders` | `orders.index` | `owner`, `cashier`, `kitchen` | Lista filtrada/paginada del tenant |
| `POST /orders` | `orders.store` | `owner`, `cashier` | Pedido interno; precios y stock del backend |
| `GET /orders/{order}` | `orders.show` | Rol operativo del tenant | Detalle del pedido |
| `PATCH /orders/{order}/status` | `orders.status` | Policy + transición válida | Redirección con estado actualizado |
| `GET /reservations` | `reservations.index` | `owner`, `cashier` | Reservas y mesas del tenant |
| `PATCH /reservations/{reservation}/status` | `reservations.status` | `owner`, `cashier` | Confirma/cancela/completa dentro de workflow |
| `POST /tables` | `tables.store` | `owner` | Crea mesa del tenant |
| `PATCH /tables/{restaurantTable}` | `tables.update` | `owner` | Actualiza mesa respetando reservas activas |

Laravel debe retornar 403 cuando el actor carece de permiso y 404 para recursos que no deben revelar existencia entre tenants. La implementación concreta de binding/policy decide el código según ruta y recurso.

## 5. Contrato controlador-servicio

### `OrderController`

- Entrada: request validado, modelo autorizado, tenant contextual.
- Delegación: `OrderWorkflow` para transiciones; persistencia de checkout en transacción de aplicación.
- Salida: `View`, `RedirectResponse` o error estándar Laravel.
- Invariantes: tenant y cliente/productos se verifican en servidor; el navegador no determina precios ni estado.

### `ReservationController`

- Entrada de disponibilidad/reserva: `date`, `time`, `duration`, `party_size`; reserva añade datos de contacto.
- Delegación: `ReservationAvailability` para buscar mesa y crear en transacción; `ReservationWorkflow` para estados.
- Salida: Blade/redirección para navegación normal; JSON pequeño cuando el cliente envía `Accept: application/json`.
- Invariantes: el backend elige mesa; no se acepta `table_id` público; la operación vuelve a validar conflictos bajo lock.

### Reglas para respuestas

- HTML exitoso: redirigir con mensaje de sesión para evitar reenvío accidental del formulario.
- HTML inválido: redirección con error bag y entrada anterior permitida.
- JSON inválido: errores de validación Laravel (`422`) sin campos sensibles.
- JSON exitoso de reserva: `201` con identificador y mensaje; no devolver entidades internas completas.
- No incluir trazas SQL, secretos, IDs de otros tenants ni datos personales innecesarios.

## 6. Contrato modelo-vista

| Vista | Datos que recibe | Acciones/formularios |
|---|---|---|
| `orders.public-catalog` | tenant, productos activos | agregar producto/cantidad y enviar checkout |
| `orders.board` | tipo de tablero, pedidos paginados con cliente/líneas | enviar transición permitida al servidor |
| `orders.index` | pedidos filtrados y paginación | filtro por fecha/estado y navegación |
| `orders.show` | pedido con cliente, líneas y producto | solicitar estado; backend aplica policy/workflow |
| `reservations.availability` | `available`, slot solicitado | presentar resultado y permitir solicitar reserva |
| `reservations.index` | reservas con mesa, mesas disponibles/configuradas | crear/editar mesas y actualizar estado según rol |

Una vista no debe recibir secretos ni un modelo sin autorización. Los controles ocultos por rol mejoran UX, pero el endpoint vuelve a autorizar.

## 7. Contrato de datos y estados

### Pedido

- `Customer`: `tenant_id`, `name`, `email`, `phone`; asociado a pedidos, no tiene CRUD CRM.
- `Order`: `tenant_id`, `customer_id`, `status`, `total`, `inventory_reserved`.
- `OrderItem`: `order_id`, `product_id`, `quantity`, `unit_price`, `subtotal`.
- `unit_price` es una captura histórica; cambios posteriores al catálogo no alteran el pedido.
- Estados: `pending → preparing → ready → completed`; cancelación según transición permitida.
- Inventario: se reserva una sola vez al crear checkout; cancelar repone una sola vez; completar no repone.

### Reserva

- `RestaurantTable`: `tenant_id`, `name`, `capacity`, `is_active`.
- `Reservation`: `tenant_id`, `table_id`, contacto del invitado, `party_size`, `starts_at`, `ends_at`, `status`.
- Estados activos para disponibilidad: `pending`, `confirmed`; terminales: `cancelled`, `completed`.
- El conflicto se detecta con comparación de intervalos `[starts_at, ends_at)` dentro del tenant.

## 8. Validación y errores

1. Validar formato y límites en Form Request o `$request->validate()`.
2. Autorizar con middleware `can:` o `Gate::authorize()`.
3. Aplicar reglas de dominio en servicio dentro de la transacción cuando exista concurrencia.
4. Errores esperados de negocio usan `ValidationException` para enlazar el error con el formulario.
5. Recursos ajenos al tenant se resuelven como no encontrados o denegados sin exponer atributos.

Los límites exactos de cantidad, duración, grupo, paginación y rate limit deben mantenerse alineados entre SRS, validaciones y pruebas.

## 9. Cuándo añadir una API

El MVP usa formularios web y componentes Livewire; no requiere una segunda aplicación frontend. Si se aprueba una SPA o app móvil:

1. Crear endpoints versionados, por ejemplo `/api/v1`, separados de las respuestas HTML.
2. Definir autenticación, CORS, rate limits, idempotencia, formato de error y paginación antes del cliente.
3. Reutilizar servicios de aplicación y policies; no duplicar reglas de pedido/reserva en controladores API.
4. Definir OpenAPI como contrato compartido y probar compatibilidad de cliente-servidor.
5. Nunca exponer el scope tenant como parámetro libre sin validar dominio, token y permisos.

## 10. Referencias del repositorio

- `src/apps/restaurant-web/routes/web.php`
- `src/apps/restaurant-web/app/Http/Middleware/ResolveTenant.php`
- `src/apps/restaurant-web/app/Tenancy/TenantManager.php`
- `src/apps/restaurant-web/app/Models/Concerns/BelongsToTenant.php`
- `src/apps/restaurant-web/app/Policies/OrderPolicy.php` y `ReservationPolicy.php`
- `src/apps/restaurant-web/app/Services/OrderWorkflow.php`, `ReservationAvailability.php`, `ReservationWorkflow.php`
- `docs/product/PRD.md` y `docs/product/SRS.md`
