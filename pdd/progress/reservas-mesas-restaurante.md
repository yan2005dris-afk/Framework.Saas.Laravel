# Plan: Reservas de mesas multitenant

Status: progress

## 1. Descripción y alcance
Work unit derivado del plan aprobado operaciones-restaurante-multitenant. Implementa S4 y los controles S5 para disponibilidad y gestión de reservas de mesa, en paralelo con pedidos públicos.

Tamaño estimado: L (~500-800 líneas).
Estrategia de entrega: tres PRs apilados de hasta 600 líneas cada uno. PR1 implementa esquema tenant-scoped, modelos, disponibilidad/reserva transaccional y prueba PostgreSQL de concurrencia. PR2 añade solicitud pública y alta inicial de mesas con UI y pruebas; apunta a PR1. PR3 añade gestión interna de reservas, estados, permisos y pantalla operativa; apunta a PR2. El usuario aprobó esta división el 2026-12-05 sin cambiar el alcance.

## 2. Dependencias previas
- pdd/progress/operaciones-restaurante-multitenant.md S4-S5
- PR1 mergeado en develop: 6850798
- TenantManager y scope BelongsToTenant existentes
- /tmp/template/SmartBooking (MIT, referencia de patrones)

## 3. Specs numeradas
- **S1**: Disponibilidad y creación de reservas — Permitir consultar disponibilidad por fecha, duración y comensales, asignar mesa con capacidad suficiente y crear reservas públicas en el subdominio del tenant. Evitar reservas solapadas concurrentes con transacción y bloqueo.
- **S2**: Gestión interna de reservas — Permitir a personal autorizado listar y gestionar reservas del tenant, incluyendo confirmar/cancelar/completar; mantener aislamiento de tenant, estados validados y pruebas de concurrencia.

## 4. Contrato de entrada
Las consultas y reservas públicas se resuelven por subdominio tenant y reciben fecha/hora, duración, número de comensales y datos de contacto. El servidor elige una mesa válida; los cambios de estado son internos y requieren rol tenant-scoped.

## 5. Contrato de salida
Disponibilidad y reservas de mesas sin solapamientos, gestión interna tenant-scoped, pruebas Feature y evidencia PDD.

## 6. Seguridad y resiliencia
Aislar mesas/reservas por tenant; validar fecha, duración y capacidad; transacciones y bloqueos para prevenir doble asignación concurrente; respetar MIT si se reutilizan fragmentos y conservar avisos.
- Destructive Testing Plan:
  Usar SQLite de pruebas o base efímera para pruebas. No resetear, borrar ni migrar destructivamente la base PostgreSQL local.

## 7. Archivos afectados
- `src/apps/restaurant-web/app/Models/DiningTable.php`, `Reservation.php`, `Tenant.php`
- migraciones de tablas y reservas
- `src/apps/restaurant-web/app/Services/ReservationService.php`
- controladores y rutas públicas/de gestión de reservas
- políticas tenant-scoped de mesas y reservas
- vistas Blade `reservations/**`, navegación y estilos existentes
- pruebas Feature de disponibilidad, integridad tenant, permisos, estados y contención concurrente
