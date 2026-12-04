# SRS — Requisitos del sistema

**Producto:** SaaS multitenant de pedidos y reservas para restaurantes
**Estado:** especificación base; requisitos comerciales y operativos pendientes se marcan como tales
**Versión:** 0.1

## 1. Propósito

Definir requisitos verificables para producto, interfaz, backend, datos y seguridad. Esta especificación complementa el PRD y no sustituye las decisiones PDD de cada implementación.

## 2. Contexto y límites

- Aplicación web Laravel sobre PostgreSQL.
- Interfaz actual server-rendered con Blade, componentes Livewire, Alpine y Vite; no se requiere SPA React.
- Una base de datos compartida con `tenant_id` y aislamiento por tenant.
- El tenant se obtiene del subdominio, nunca de un campo de formulario.
- Dominio central para registro y páginas generales; subdominio para la operación del restaurante.
- Sin pagos en línea ni facturación SaaS en el MVP.

## 3. Actores y autorización

| Actor | Permisos principales |
|---|---|
| Visitante | Consultar menú/disponibilidad y enviar pedido o solicitud de reserva en el subdominio activo |
| `owner` | Administrar menú, mesas, personal y operación de su tenant; consultar pedidos/reservas |
| `cashier` | Consultar/gestionar pedidos y reservas según políticas; no administrar personal ni configuración propietaria |
| `kitchen` | Consultar pedidos y avanzar estados de preparación permitidos; no operar reservas ni personal |
| Operador global | No incluido en el MVP; requiere diseño de permisos y auditoría separado |

Todos los permisos internos deben comprobar simultáneamente identidad, tenant del usuario, tenant de la solicitud y política de la acción. Un identificador válido de otro tenant no otorga acceso.

## 4. Requisitos funcionales

### Identidad y tenants

- **FR-TEN-01:** El sistema permitirá registrar un tenant y su primer usuario propietario con slug único.
- **FR-TEN-02:** El middleware resolverá el tenant a partir del host y limpiará el contexto antes de procesar cada solicitud.
- **FR-TEN-03:** Si el tenant del subdominio no existe, la respuesta será 404.
- **FR-TEN-04:** Las consultas y escrituras tenant-scoped fallarán cerradas si no hay tenant resuelto.
- **FR-TEN-05:** Una sesión autenticada no podrá utilizar un subdominio de otro tenant para leer o mutar datos.

### Catálogo y pedidos

- **FR-ORD-01:** El menú público mostrará únicamente productos activos del tenant actual.
- **FR-ORD-02:** El checkout aceptará datos del comprador, producto y cantidad; ignorará cualquier `tenant_id`, precio o total enviado por el cliente.
- **FR-ORD-03:** El servidor validará que cada producto pertenezca al tenant, esté activo y tenga stock suficiente.
- **FR-ORD-04:** El servidor calculará precio capturado, subtotales y total con precisión monetaria definida; no confiará en cálculos del navegador.
- **FR-ORD-05:** La escritura del pedido, sus líneas y la reserva de stock ocurrirán en una transacción. El bloqueo de filas impedirá sobreventa concurrente.
- **FR-ORD-06:** Errores de validación no dejarán clientes, pedidos ni reservas parciales.
- **FR-ORD-07:** Caja y cocina podrán consultar los pedidos de su tenant mediante vistas acordes a sus permisos.
- **FR-ORD-08:** Las transiciones de estado se validarán en el backend y se rechazarán transiciones no permitidas.
- **FR-ORD-09:** Cancelar un pedido devolverá stock como máximo una vez y solo cuando ese pedido hubiera reservado stock.
- **FR-ORD-10:** Completar un pedido no devolverá stock reservado.
- **FR-ORD-11:** El sistema no cobrará pagos ni almacenará datos de tarjeta en este alcance.
- **FR-ORD-12:** Cada pedido se asociará a un `Customer` tenant-scoped con nombre y datos de contacto. El cliente se crea desde el flujo de pedido; no existe un directorio CRM independiente.
- **FR-ORD-13:** La migración de `Contact` a `Customer` conservará IDs, tenant, nombre, email, teléfono e historial de pedidos; los campos CRM `company` y `notes` se retirarán.

Estados objetivo para pedidos: `pending`, `preparing`, `ready`, `completed`, `cancelled`.

| Estado actual | Destinos permitidos |
|---|---|
| `pending` | `preparing`, `cancelled` |
| `preparing` | `ready`, `cancelled` |
| `ready` | `completed`, `cancelled` |
| `completed` | Ninguno |
| `cancelled` | Ninguno |

El rol cocina solo puede avanzar los estados de preparación que permita la política; el propietario/cajero puede ejecutar las demás acciones autorizadas. Los cambios deben respetar las políticas Laravel vigentes.

### Mesas y reservas

- **FR-RES-01:** El propietario podrá crear y actualizar mesas de su tenant con nombre, capacidad y estado activo.
- **FR-RES-02:** El visitante podrá consultar disponibilidad enviando fecha, hora, duración y tamaño del grupo.
- **FR-RES-03:** El sistema solo propondrá mesas activas cuya capacidad alcance el tamaño del grupo.
- **FR-RES-04:** El servidor seleccionará la mesa; el cliente no elegirá un `table_id` autoritativo.
- **FR-RES-05:** Una solicitud pública guardará nombre y teléfono requeridos y correo opcional, con tenant tomado del contexto.
- **FR-RES-06:** La reserva y selección/bloqueo de mesa serán transaccionales. Los intervalos se tratarán como `[inicio, fin)`; dos reservas activas se solapan si `existente.inicio < nueva.fin` y `existente.fin > nueva.inicio`.
- **FR-RES-07:** Las consultas de disponibilidad y creación de reserva tendrán límites de tasa configurados.
- **FR-RES-08:** Personal autorizado podrá listar y confirmar, cancelar o completar reservas del tenant.
- **FR-RES-09:** La capacidad de una mesa no podrá reducirse por debajo del tamaño de una reserva activa asociada.

Estados objetivo de reservas: `pending`, `confirmed`, `cancelled`, `completed`; `pending` y `confirmed` ocupan mesa. `cancelled` y `completed` son terminales.

### Personal y configuración

- **FR-STAFF-01:** Solo el `owner` administrará usuarios internos y sus roles dentro de su tenant.
- **FR-STAFF-02:** El rol almacenado será un valor permitido por el dominio y no podrá elevarse enviando campos arbitrarios.
- **FR-STAFF-03:** Los formularios validarán límites y formato de datos en servidor y devolverán errores accesibles en la interfaz.

### Suscripción del SaaS — fase posterior

- **FR-BILL-01:** La propuesta comercial usa suscripción mensual, pero este requisito no pertenece al MVP técnico actual.
- **FR-BILL-02:** Antes de activarlo se definirán planes, trial, moneda, impuestos, cobro, cancelación, morosidad y límites.
- **FR-BILL-03:** Ninguna restricción de plan debe implementarse hasta tener un contrato de planes aprobado y mecanismos de soporte/exportación.

## 5. Requisitos de interfaz y contratos

- **UI-01:** Formularios web usarán rutas nombradas, protección CSRF, validación Laravel y mensajes de error asociados al campo.
- **UI-02:** Las vistas recibirán modelos/DTOs ya autorizados y datos necesarios; no decidirán permisos ni precios.
- **UI-03:** Livewire/Alpine podrá mejorar interacción, pero cualquier mutación se volverá a validar en servidor.
- **UI-04:** Las pantallas principales funcionarán en anchuras móviles y de escritorio y tendrán labels, foco visible y mensajes de estado accesibles.
- **UI-05:** No crear un contrato REST general para una SPA en el MVP. Los endpoints JSON de reserva, cuando se soliciten con `Accept: application/json`, son una representación adicional del mismo controlador web, no una API versionada.

La tabla de rutas y los contratos de entrada/salida aparecen en [Contratos Laravel](../architecture/laravel-contracts.md).

## 6. Requisitos no funcionales

- **NFR-SEC-01:** Autorización por Policy/Gate y aislamiento tenant en todas las operaciones internas.
- **NFR-SEC-02:** Validar en servidor, escapar salida Blade y evitar asignación masiva de campos no permitidos.
- **NFR-SEC-03:** Aplicar throttling a endpoints públicos sensibles y no exponer existencia de recursos de otro tenant.
- **NFR-SEC-04:** No almacenar secretos de pago ni datos completos de tarjetas.
- **NFR-DATA-01:** Relaciones de base de datos deben impedir asociaciones cruzadas cuando el esquema permita claves foráneas compuestas.
- **NFR-DATA-02:** Operaciones que cambian stock o asignación de mesas deben ser transaccionales e idempotentes ante reintento donde aplique.
- **NFR-REL-01:** Las migraciones deben ser reproducibles desde una base vacía y documentar compatibilidad con datos existentes.
- **NFR-OBS-01:** Errores de transacción, autorización y notificación deben poder investigarse sin registrar contraseñas ni secretos.
- **NFR-PERF-01:** Objetivos numéricos de respuesta y concurrencia quedan pendientes de medición con carga representativa.
- **NFR-PRIV-01:** Se debe decidir retención, exportación y borrado de datos de clientes antes del lanzamiento comercial.
- **NFR-ACC-01:** Flujos web deben poder operarse por teclado, mostrar foco y asociar errores con controles.
- **NFR-LOC-01:** Zona horaria del restaurante, moneda, impuestos e idiomas deben configurarse antes de habilitar operación fuera del piloto inicial.

## 7. Datos principales

| Entidad | Datos relevantes | Relación y reglas |
|---|---|---|
| Tenant | nombre, slug | raíz del aislamiento; slug único |
| User | tenant_id, name, email, role | pertenece a un tenant; email único según esquema actual |
| Product | tenant_id, name, price, stock, is_active | precio/stock no negativos; menú solo activos |
| Customer | tenant_id, name, email, phone | datos del comprador asociados a pedidos; sin CRUD CRM |
| Order | tenant_id, customer_id, status, total, inventory_reserved | agregado de pedido; total y estado server-side |
| OrderItem | order_id, product_id, quantity, unit_price, subtotal | precio capturado al crear; tenant compatible con pedido/producto |
| RestaurantTable | tenant_id, name, capacity, is_active | capacidad positiva; solo mesa activa disponible |
| Reservation | tenant_id, table_id, guest data, party_size, starts_at, ends_at, status | intervalo y mesa pertenecen al tenant |

La estructura real de columnas y migraciones es la fuente final; los nombres anteriores describen el contrato de dominio.

## 8. Reglas de validación

- Pedido: 1–50 líneas, cantidades enteras positivas; los máximos deben mantenerse alineados entre HTML, validación y lógica de dominio.
- Reserva: fecha no pasada; formato de hora definido por el tenant; duración y tamaño de grupo dentro de límites configurados.
- Mesa: capacidad positiva y no menor que el tamaño de reservas activas existentes.
- Rechazar recursos no pertenecientes al tenant sin revelar su contenido.
- Ante una condición de carrera, volver a comprobar disponibilidad/stock dentro de la transacción; una consulta previa no garantiza la escritura.

## 9. Criterios de aceptación transversales

1. Pruebas Feature cubren flujos felices, validación, autorización y acceso cruzado a tenants.
2. Pruebas de PostgreSQL aislado cubren restricciones y bloqueos que SQLite no representa.
3. Cada entrega documenta comandos ejecutados, resultados reales y límites `not_run`.
4. Las pruebas nunca usan `migrate:fresh` contra la base persistente local del desarrollador.
5. El tamaño de cada PR se mide contra su base real y no supera 600 líneas según la regla del repositorio.

## 10. Trazabilidad

| Área | Fuente de producto/PDD | Código Laravel previsto |
|---|---|---|
| Tenant y roles | `pdd/progress/operaciones-restaurante-multitenant.md` S1 | middleware, `TenantManager`, `BelongsToTenant`, policies, `StaffController` |
| Pedidos | `pdd/progress/pedidos-publicos-operacion.md` | `OrderController`, `OrderWorkflow`, `Order`, rutas y vistas `orders/*` |
| Reservas | `pdd/progress/reservas-mesas-restaurante.md` | `ReservationController`, `ReservationAvailability`, `ReservationWorkflow`, modelos y vistas `reservations/*` |

## 11. Pendientes de especificación

- Horarios semanales, cierres, días festivos y zona horaria por restaurante.
- Si las reservas requieren aprobación manual, depósitos o recordatorios.
- Política de cancelación/no-show y texto legal para clientes.
- País, moneda, formato de impuestos y privacidad.
- Reglas de acceso del soporte SaaS y auditoría de cambios.
- Límites reales de volumen y objetivos de disponibilidad/latencia.
