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

## Implementación por cortes
- **Corte 1 listo para revisión**: deployable Laravel/PHP, Postgres privada, health checks, tenant/sucursal y configuración regional validada con overrides, lookup por slugs tenant/sucursal ligado en base de datos.
- **Fuera de este corte**: provisioning autenticado, mesas/QR, políticas delivery, Pact y conexión BFF. Identity principal/scopes y contratos de esos flujos deben quedar fijados antes de implementarlos.
- **Evidencia**: PHPUnit SQLite en memoria: 6 tests, 13 assertions; Docker Compose `config --quiet`: exit 0; `git diff --check`: limpio. Diff del corte: 552 líneas antes de registrar este PDD, bajo el máximo de 600.
- **Not run**: Pact HTTP y pruebas PostgreSQL. Pact espera el contrato de Identity; la prueba actual usa SQLite, no demuestra comportamiento/concurrencia específico de PostgreSQL.
- **Contrato de fase 1**: `src/contracts/openapi/v1/restaurant-profile.yaml` conserva slugs como localizadores públicos y define tenant/branch UUID opacos en la respuesta. El deployable del corte 1 aún necesita persistir/devolver dichos UUID antes de anunciar conformidad; no son claves de autorización.
- **Validación del contrato**: Docker Compose parseó los YAML y reportó únicamente campos OpenAPI/AsyncAPI desconocidos para su propio esquema; no hay linter OpenAPI/AsyncAPI disponible (`not_run`). Pact provider y conformidad HTTP del deployable quedan pendientes.

## Corte de referencias públicas
- Tenant y sucursal conservan sus PK incrementales solo dentro del servicio y ahora tienen `public_id` UUID estable, generado por el servidor y expuesto como `tenant.id` / `branch.id` según OpenAPI. El identificador público no autentica ni autoriza.
- La migración 000002 agrega y backfillea UUIDs en bases ya migradas; su rollback elimina las columnas. El lookup continúa ligado por ambos slugs y mantiene la precedencia de configuración regional.
- Evidencia: Docker PHPUnit **7 tests, 23 assertions**; backfill de filas legacy y rollback comprobados; Compose `--profile test config --quiet` exit 0; `git diff --check` limpio.

## Resolución de tenant sin sucursal
- **Listo para revisión**: `GET /api/v1/tenants/{tenantSlug}` devuelve el UUID público del tenant y su configuración regional efectiva, para que el BFF establezca contexto antes del login de staff sin confiar en un ID del navegador.
- La ruta se documenta en OpenAPI y comparte el mismo esquema de respuesta regional que la resolución tenant+sucursal, sin rama ni configuración override.
- Evidencia: Docker PHPUnit **9 tests, 26 assertions**; Compose `--profile test config --quiet` exit 0; `git diff --check` limpio; PR-size **151/600 líneas**.
- Lint semántico OpenAPI: `not_run`, Spectral/Redocly no están instalados. El YAML fue revisado estructuralmente.

## Estado T3: mesas y QR
- En curso en dos PRs apilados: contrato OpenAPI y persistencia tenant/branch-scoped primero; API autenticada para administrar mesas/QR y resolución pública de token después.
- El secreto QR se almacena solo como SHA-256; se entrega en el cuerpo de resolución, no en URL, y los identificadores públicos nunca autorizan operaciones.
- T3a se integró en PR #51 a `develop` (commit merge `286b570`). T3b se implementa desde `feature/profile-table-qr-api`: validación local RS256/kid/audience/issuer/sujeto/tenant/scopes, operaciones owner con aislamiento por tenant, rotación/revocación transaccional y resolución QR pública rate-limited.
- T3b API lista para revisión: PHPUnit **17 tests, 95 assertions**; Compose test config, `jq` y `git diff --check` correctos. La verificación Pact de Profile queda para la integración BFF/Ordering porque aún no existe un consumer pact para estas rutas.
