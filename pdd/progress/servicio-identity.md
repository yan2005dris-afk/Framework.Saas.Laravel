# Plan: Microservicio Identity

Status: progress

## 1. Descripción y alcance
Separar autenticación/autorización de staff y customers por tenant en un servicio independiente con PostgreSQL privado, email único dentro del tenant para customer y APIs/eventos con contratos Pact.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de `base-microservicios-kafka` y del contrato tenant/QR de Restaurant Profile, no de su despliegue. Define el principal autenticado y sus scopes de staff/customer que consumen BFF y Catalog.
- Implementación de Tanda 1 en paralelo solo después de congelar el contrato común: tenant context de Profile, principal/scopes de Identity, producto/SKU de Catalog y reserva de Inventory. Catalog no debe depender de una base de datos ni de una llamada no versionada a Identity.

## 3. Specs numeradas
- **S1**: Microservicio Identity — Separar autenticación/autorización de staff y customers por tenant en un servicio independiente con PostgreSQL privado, email único dentro del tenant para customer y APIs/eventos con contratos Pact.

## 4. Contrato de entrada
Registro/login customer dentro del tenant resuelto; endpoints de identidad/claims para BFF y staff; claves de tenant no se aceptan de forma autoritativa desde el cliente.

## 5. Contrato de salida
Salida: credenciales, sesiones/tokens y autorización de staff/customer; email customer único por tenant; APIs con Pact, eventos mínimos de identidad y PostgreSQL privada. Mantener staff/customer como scopes distintos.

## 6. Seguridad y resiliencia
- Hash seguro de credenciales, throttling, revocación, protección anti-enumeración, tokens de corta duración y validación de tenant. Nunca publicar secretos/PII en eventos Kafka.

## 7. Archivos afectados
- src/services/identity/**; src/contracts/http/**; contracts/pacts/**; migración de identidad legacy documentada.

## Corte de contratos de fase 1
- **Contrato de principal congelado** en `src/contracts/schemas/v1/principal-context.schema.json`: principal staff/customer con `tenant_id` opaco y scopes `owner`, `cashier`, `kitchen` o `customer`. La decisión de transporte se documenta abajo y se especifica en OpenAPI.
- Antes de invocar Identity, el BFF resuelve el tenant con Profile y obtiene `tenant_id`: usa la resolución tenant+branch para pedidos QR y `GET /api/v1/tenants/{tenantSlug}` para login staff sin sucursal. El resolver tenant-only está en el PR #40. Identity autentica el workload y exige un UUID de tenant bien formado como scope; falla cerrada si falta o es inválido. No consulta Profile en este flujo; `tenant_id` solo no concede acceso y nunca se acepta como autoridad desde el browser. El BFF responde 404 si Profile no resuelve el contexto.
- **Pendiente**: credenciales/sesiones, implementación de endpoints y Pact provider.
- **Validación del corte original**: esquema JSON Schema Draft 2020-12 válido; ejemplo de principal staff validado.

## Contrato HTTP de autenticación
- Contrato BFF↔Identity en `src/contracts/http/identity-v1.yaml`, incluido en el PR #41: registro customer, login customer/staff, rotación de refresh y logout/revocación.
- Fija mTLS del workload BFF, `tenant_id` derivado de Profile, JWT access corto, refresh opaco hasheado y rotatorio, cookie BFF `SameSite=Lax` y protección CSRF de Laravel.
- Validación: YAML parseado, 5 operaciones y referencias locales revisadas; `git diff --check` limpio; revisión independiente sin bloqueos; Pandorx PR-size **342/600 líneas**.
- Lint semántico OpenAPI: `not_run`, Spectral/Redocly no están instalados. La implementación de tokens y los Pact provider tests quedan para el siguiente corte.

## Corte T2a: firma de access tokens
- Plan aprobado y movido a `pdd/progress/identity-token-core.md`.
- Este PR implementa RS256, claims canónicos, keyring por `kid` y configuración del access token. No expone rutas HTTP.
- La persistencia y rotación de refresh queda en el segundo PR del mismo plan; endpoints de login/registro/refresh/logout, enforcement runtime de mTLS y JWKS siguen después.
- Evidencia parcial del PR JWT/access: Docker PHPUnit **15 tests, 57 assertions**; Compose config y `git diff --check` correctos; revisión independiente sin blockers; PR-size **451/600 líneas** (por encima de la recomendación orientativa de 400, bajo el límite estricto).

## Decisión aprobada: autenticación BFF e Identity
- El navegador usa únicamente una cookie de sesión Laravel del BFF, con `HttpOnly`, `Secure` en producción y `SameSite=Lax`; tokens de Identity no se entregan ni almacenan en el browser. El BFF regenera la sesión al autenticar y la invalida al cerrar sesión. Las mutaciones del BFF requieren protección CSRF de Laravel; se valida `Origin` cuando el navegador lo envía.
- El BFF autentica a customer/staff contra Identity por mTLS workload-to-workload. Identity devuelve un access token JWT firmado y de vida corta, además de un refresh token opaco. El BFF mantiene ambos secretos solo en su almacenamiento de sesión server-side.
- Identity almacena únicamente el hash del refresh token. Cada refresh rota el token; el uso de un token anterior revoca la familia de sesión. Logout revoca la familia indicada. Los access JWT caducan pronto; no se promete revocación instantánea del access token salvo que un consumidor consulte revocación adicional.
- Los claims del access JWT incluyen `iss`, `sub`, `aud`, `iat`, `exp`, `jti`, `tenant_id`, `actor_type` y `scopes`; los servicios verifican firma, issuer, audience, vigencia y autorización. El payload corresponde al esquema `principal-context`, pero el contexto por sí solo no es token.
- Las peticiones del browser no contienen un `tenant_id` autoritativo. En flujos QR/menú, el BFF resuelve el par tenant+branch; para login staff sin sucursal, resuelve el tenant por slug. En ambos casos pasa el `tenant_id` resultante a Identity solo por mTLS workload-to-workload. Identity lo usa como scope obligatorio de la operación y falla cerrada si falta; no recibe slugs ni acepta ese contexto directamente del browser.
- Staff y customer usan login separado. Customer puede registrarse dentro del tenant actual; los scopes los asigna Identity y no son entrada del browser ni del BFF.
- El contrato HTTP de esta decisión está en `src/contracts/http/identity-v1.yaml`. Refresh token de alta entropía es opaco, rotatorio y almacenado hashed en Identity.
- **Decisiones de token aprobadas para T2a**: RS256 con `firebase/php-jwt` 7.2.2, audiencia común exacta `restaurant-services`, access JWT de 300 segundos, refresh family absoluta de 30 días, refresh aleatorio de 256 bits almacenado como SHA-256 y keyring por `kid` con retención de claves anteriores hasta que caduquen access tokens.
- **Pendiente antes de producción**: verificación de email, publicación JWKS y distribución/rotación operativa de claves, emisión/rotación de certificados mTLS y audiencias dedicadas por servicio. El BFF no debe reenviar cookies ni confiar en headers de principal no firmados.

## Implementación por cortes
- **T1 foundation listo para revisión**: deployable Laravel/PHP, PostgreSQL privada, health checks, principal con UUID estable, tenant UUID opaco sin FK cross-service, scopes staff/customer compatibles con el contrato y email customer normalizado/único por tenant.
- No se implementaron login/registro, emisión de principal ni sesiones/tokens. No se copiaron ni alteraron registros legacy.
- **Migración legacy**: futuro corte con dry-run y conteo fuente/destino, mapping estable legacy ID→principal UUID, copia/verificación de tenant/email/scopes, cambio reversible de lectura y retención de origen hasta aceptación; eliminación sería una operación separada.
- **Evidencia T1**: Docker Compose `config --quiet`: exit 0; PHPUnit en SQLite en memoria: 8 tests, 15 assertions; incluye regresión de scope del tipo staff permitido pero no asignado; `git diff --check`: limpio. PostgreSQL real y migración de datos legacy: `not_run`.
