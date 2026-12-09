# Product

<!-- impeccable:product-schema 1 -->

## Platform

web

## Users

- Restaurante independiente: propietario que configura su local y supervisa pedidos, mesas y personal.
- Personal operativo del restaurante: caja (`cashier`) y cocina (`kitchen`), con permisos distintos por tenant.
- Cliente del restaurante: consulta el menú, envía un pedido o solicita una reserva desde el subdominio público.

## Product Purpose

Dar a restaurantes una aplicación web para publicar su menú, recibir pedidos y solicitudes de reserva, y coordinar su trabajo diario de caja y cocina. El éxito significa que un local puede ponerse en marcha sin equipo técnico, operar esos flujos en un mismo lugar y mantener aislados los datos de cada organización.

## Positioning

Hipótesis comercial recomendada: suscripción mensual previsible por restaurante, sin comisión por pedido en la oferta inicial. La disposición de pago, los planes y los precios todavía requieren validación con restaurantes.

## Operating Context

- Los propietarios configuran el restaurante desde un panel privado.
- Caja y cocina trabajan desde vistas web según sus roles.
- Los clientes entran por el subdominio del restaurante en navegadores de escritorio o móvil.
- La aplicación resuelve el tenant por dominio; las operaciones internas aplican autorización tenant-scoped.
- La interfaz actual está construida con Laravel, Blade, Livewire, Alpine, Vite y PostgreSQL.

## Capabilities and Constraints

- El producto se centra en pedidos de restaurante, inventario de productos, reservas de mesas y roles owner/cashier/kitchen.
- El usuario pidió retirar la lógica de proyectos/tareas y el CRM genérico de contactos.
- Los datos de compradores de pedidos deben convertirse en el concepto de dominio Cliente/Customer; no se desea una pantalla CRM independiente.
- Una organización corresponde actualmente a un tenant con subdominio; multi-sucursal queda sin definir.
- No hay pagos en línea, billing de suscripciones ni precios comerciales aprobados en el alcance actual.
- La SPA React no es un requisito; se conserva el stack Blade/Livewire/Alpine existente.

## Evidence on Hand

- Requisitos y propuesta de negocio en `docs/product/PRD.md` y `docs/product/SRS.md` cuando se integren.
- Arquitectura Laravel actual en `src/apps/restaurant-web/routes/web.php`, `src/apps/restaurant-web/app/`, `src/apps/restaurant-web/resources/views/` y `src/apps/restaurant-web/resources/css/app.css`.
- Plan PDD de pedidos, reservas y roles en `pdd/progress/`.
- El repositorio no contiene un logo, una identidad de restaurante aprobada, fotografías reales, testimonios ni métricas comerciales verificadas. No inventar prueba social ni precios.

## Product Principles

1. El servidor decide tenant, precio, stock, disponibilidad y permisos.
2. Caja y cocina ven solo lo necesario para su trabajo.
3. El sistema ofrece un costo de software previsible; la suscripción sigue siendo una hipótesis por validar.
4. Un restaurante puede operar los flujos centrales desde web móvil sin instalar una app.
5. Los datos del comprador sirven al pedido y su historial; no se convierten en un CRM genérico.

## Accessibility & Inclusion

La interfaz web debe funcionar con teclado, nombres accesibles, foco visible, errores asociados a campos, contraste legible y reflow a 320 px y 200 % de zoom. Las preferencias de movimiento reducido deben respetarse.
