# Plan: Microservicio Restaurant Profile

Status: progress

## 1. Descripción y alcance
Extraer ownership de tenants, sucursales, país/zona horaria/moneda/locale, mesas, QR y políticas de delivery a un deployable Laravel/PHP con PostgreSQL privado y APIs/eventos versionados.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de `base-microservicios-kafka`. Es la autoridad de tenant, sucursal y resolución del QR; congela el contrato de contexto tenant/QR que consume el resto de la tanda.
- Antes de implementar la tanda en paralelo, debe quedar mergeado el contrato común de fase 1: resolución pública QR, contexto de tenant y referencias de sucursal/mesa. La implementación de Profile no requiere que Identity, Catalog o Inventory estén desplegados.

## 3. Specs numeradas
- **S1**: Microservicio Restaurant Profile — Extraer ownership de tenants, sucursales, país/zona horaria/moneda/locale, mesas, QR y políticas de delivery a un deployable Laravel/PHP con PostgreSQL privado y APIs/eventos versionados.

## 4. Contrato de entrada
Comandos autenticados de administración para tenant/sucursal/mesa/QR/config regional; consulta pública del QR opaco para resolver restaurante y mesa. Toda acción incluye contexto autenticado de tenant.

## 5. Contrato de salida
Salida: owner de tenant, sucursal, país, timezone IANA, moneda, locale, mesas, QR revocable y política/cargos de delivery; PostgreSQL privada, API/eventos versionados y Pact verificados.

## 6. Seguridad y resiliencia
- QR opaco, revocable y rate-limited; no confiar en tenant/table IDs del navegador. Config ISO/IANA validada; aislamiento tenant y auditoría de cambios.

## 7. Archivos afectados
- src/services/restaurant-profile/**; src/contracts/**; infra/compose/**; docs/architecture/service-data-ownership.md.
