# Plan: Microservicio Catalog

Status: progress

## 1. Descripción y alcance
Poseer categorías, productos, modificadores, precios y disponibilidad publicada; exponer menú público y emitir cambios versionados, con base PostgreSQL privada.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de `base-microservicios-kafka`, del tenant context de Profile y del contrato de principal/scopes de Identity; no depende de despliegues de esos servicios.
- Congela producto, variante/SKU, modificadores, moneda y disponibilidad antes de implementar en paralelo con la tanda. Inventory consume ese contrato sin consultar la base de Catalog. Las mutaciones administrativas reciben identidad/roles versionados por HTTP; el menú público no requiere sesión de customer.

## 3. Specs numeradas
- **S1**: Microservicio Catalog — Poseer categorías, productos, modificadores, precios y disponibilidad publicada; exponer menú público y emitir cambios versionados, con base PostgreSQL privada.

## 4. Contrato de entrada
Lectura pública del menú por tenant/sucursal; comandos staff autorizados para categorías, productos, modificadores, precio y disponibilidad.

## 5. Contrato de salida
Salida: catálogo publicado con precios/moneda y disponibilidad; API pública/admin con Pact; eventos versionados de catálogo; PostgreSQL privada. No reserva ni descuenta stock.

## 6. Seguridad y resiliencia
- Tenant/rol validados en servidor; precio y disponibilidad no se aceptan del browser como autoridad; eventos sin PII.

## 7. Archivos afectados
- src/services/catalog/**; src/contracts/http/**; contracts/events/**; contratos Pact.

## Corte de contratos de fase 1
- **Contrato congelado** en `src/contracts/openapi/v1/catalog.yaml` y `src/contracts/schemas/v1/catalog-product-published.schema.json`: menú publicado por tenant/sucursal, productos con al menos una variante vendible, SKU único dentro del tenant, modificadores, precio decimal-string con moneda ISO 4217 y disponibilidad/evento versionado. Productos simples usan una variante por defecto.
- El browser no es autoridad para tenant, precio o disponibilidad; Catalog no reserva inventario. El tenant/branch se resuelven con Profile.
- **Corte T1 implementado**: deployable Catalog con health checks, Postgres privada y migraciones/modelos para categorías, productos, variantes, SKU y modificadores. IDs tenant/branch son UUID opacos sin FK externa; constraints compuestas evitan asociaciones de categoría/producto entre tenants o sucursales. SKU es único por tenant.
- **Corte T2 implementado**: `GET /api/v1/tenants/{tenantSlug}/branches/{branchSlug}/menu` resuelve los slugs por HTTP con Profile (`PROFILE_SERVICE_URL`) y usa exclusivamente sus UUID tenant/sucursal y moneda para consultar Catalog. La consulta limita productos, variantes vendibles y modifiers a tenant+sucursal+moneda; importes salen como decimal strings. Profile 404 se conserva como 404; errores HTTP, timeout, configuración ausente o contexto inválido producen 503. Las mutaciones administrativas, eventos y Pact provider siguen pendientes.
- **Pruebas T2**: fake HTTP de Profile cubre resolución y aislamiento tenant/sucursal, omisión de producto/variante no disponible, payload exacto y dinero como strings con moneda regional, Profile 404, respuesta 503 y timeout 503.
- **Validación del corte**: esquema JSON Schema Draft 2020-12 del evento válido y ejemplo de payload aceptado; el precio se transmite como decimal string con moneda, no como float. Linter OpenAPI no disponible (`not_run`).
- **Evidencia T1**: Compose `config --quiet` exit 0; PHPUnit 4 tests, 10 assertions passed; `git diff --cached --check` limpio. Diff T1: 594 líneas de 600 permitidas.
- **Evidencia T2**: `LOCAL_UID=1000 LOCAL_GID=1000 DB_PASSWORD=test docker compose -f src/services/catalog/compose.yml --profile test run --build --rm test` → PHPUnit 10 tests, 28 assertions passed (PHP 8.4.28 / PHPUnit 12.5.47). `DB_PASSWORD=test PROFILE_SERVICE_URL=http://restaurant-profile-web docker compose -f src/services/catalog/compose.yml config --quiet` → exit 0; `git diff --check` → limpio. Diff T2 contra `origin/develop`: 280 líneas (280 adiciones/eliminaciones combinadas), dentro del máximo de 600.
