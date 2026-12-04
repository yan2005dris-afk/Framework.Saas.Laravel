# Task: Rediseño de interfaz y dominio de restaurante

Slug: interfaz-restaurante
Status: progress
Date: 2026-12-04

## Context

La app aún expone módulos de demostración de proyectos/tareas y un CRM genérico de contactos. El producto acordado es un SaaS multitenant para restaurantes con pedidos, reservas, menú y personal por rol. El usuario pidió eliminar el dominio de proyectos/contactos y cambiar la interfaz para que represente restaurantes. El comprador de pedidos será `Customer`; no habrá CRUD independiente de clientes.

El cambio se ejecutará en work units apiladas desde `develop`, con aprobación PDD antes de tocar producción y revisión del diseño visual antes de escribir la nueva identidad. La marca no tiene logo ni recursos visuales que deban preservarse.

## Specs

- **S1 — Retiro del dominio legado:** eliminar proyectos/tareas de rutas, dashboard, navegación, seeders, controladores, modelos, vistas, Livewire y pruebas. Retirar las pantallas/rutas/controlador CRM de contactos. La limpieza de tablas legacy queda explícita en el plan y se migra sin resetear la base persistente del usuario.
- **S2 — Cliente de pedido:** sustituir `Contact`/`contact_id` por `Customer`/`customer_id`; conservar tenant, nombre, email/teléfono e historial de pedidos. El cliente se crea/actualiza desde flujos de pedido y no tiene una pantalla CRM. Eliminar campos CRM `company`/`notes`.
- **S3 — Identidad visual y shell de restaurante:** definir `DESIGN.md` y dirección de superficie con Impeccable; reemplazar la apariencia de starter Breeze en navegación, página pública, autenticación y dashboard; mantener Blade, Livewire, Alpine, Vite y flujos actuales.
- **S4 — Vistas de operación:** rediseñar menú/checkout, listas/detalle/tableros de pedidos y vistas de productos/personal; añadir reservas al shell cuando el backend de reservas esté integrado. Cada rol ve solo sus acciones.
- **S5 — Calidad transversal:** conservar aislamiento tenant, autorización, precios/stock/estados server-side, flujos accesibles y responsive; eliminar enlaces/rutas muertas; guardar evidencia de pruebas por work unit.

## Tasks

- [x] T1a: Retirar proyectos/tareas y sus registros demo; conservar intacto el modelo Contact temporalmente usado por pedidos.
- [x] T1b: Retirar el módulo CRM de contactos y todos sus accesos; mantener los datos de pedido para la migración T2.
- [x] T2: Migrar `Contact` a `Customer` y actualizar los contratos de pedidos y documentación.
- [x] T3a: Aplicar la identidad visual al shell autenticado, navegación por rol y dashboard.
- [x] T3b: Rediseñar la landing de tenant, catálogo público y formularios auth.
- [x] T4a: Rediseñar checkout, tableros, lista y detalle de pedidos.
- [x] T4b: Rediseñar administración de productos y personal.
- [ ] T5: Integrar las pantallas de reservas con el backend de reservas ya disponible y cerrar accesibilidad/responsive.

## Log

- L1: Work item scaffolded with Pandorx; plan detallado pendiente de aprobación humana.
- L2: Confirmado por el usuario que no hay marca que preservar.
- L3: Confirmado por el usuario retirar el CRM de contactos y representar compradores como clientes de pedidos.
- L4: Plan aprobado por el usuario, incluida la eliminación de registros legacy de proyectos/tareas; Pandorx lo movió a `pdd/progress/`.
- L5: Dirección visual aprobada por el usuario: “Etiquetas de lote del mercado”; build path code-led. Contrato registrado en `DESIGN.md` y `.impeccable/surfaces/restaurant-operations.md`.
- L6: T1 se divide en T1a y T1b apilados porque el diff de retiro legacy combinado supera las 600 líneas por PR.
- L7: T1a quedó en el PR #10, apilado sobre el PR documental #9; la migración destructiva no se ejecutó contra ninguna base local.
- L8: T1b retira la interfaz CRM y sus datos demo; `Contact` permanece solo para el flujo de pedidos hasta T2.
- L9: T1b quedó en el PR #11 sobre #10. T2 renombra las tablas/clave para conservar IDs, tenants, comprador e historial de pedidos, y elimina company/notes.
- L10: Se añadió cobertura de migración que reconstruye un esquema legado en una base de prueba efímera y comprueba que cliente, tenant e identidad del pedido se conservan.
- L11: La aplicación y las vistas de pedido ya usan `Customer`/`customer_id`; el diff queda pendiente de validación en runtime y publicación del PR T2.
- L12: La migración pasó en SQLite efímero y la suite completa quedó en 41 pruebas aprobadas (183 aserciones); `docker/app/Dockerfile` ahora incluye `pdo_sqlite`, como requiere phpunit.xml.
- L13: PR #12 contiene T2; PR #8 actualiza PRD/SRS/contratos para `Customer`. T3 y T4 se dividen en unidades apiladas para mantener cada diff debajo de 600 líneas.
- L14: PR #13 implementa T3a (shell autenticado, navegación por rol y dashboard) con 418 líneas modificadas y `git diff --check` limpio. T3b rediseña landing, catálogo público y auth desde esa base.
- L15: PR #14 contiene T3b: portada central/tenant, catálogo/checkout y acceso/registro, con 341 líneas modificadas y `git diff --check` limpio. T4a actualiza vistas de creación, lista, detalle y tableros de pedidos sin cambiar rutas ni reglas del servidor.
- L16: T4a conserva los contratos, roles, filtros, cambios de estado y precios de servidor; el diff de pedidos queda en 221 líneas modificadas y `git diff --check` limpio.
- L17: T4b actualiza catálogo/productos y equipo conservando formularios, campos y permisos existentes; estados vacíos y formularios se adaptan a móvil. El diff queda en 136 líneas modificadas y `git diff --check` limpio.
- L18: No hay modelos, rutas, migraciones ni vistas de reservas en la base actual de T4b; T5 queda pendiente de integrar el backend para no publicar navegación rota ni simular disponibilidad.
