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
- **Contrato congelado** en `src/contracts/schemas/v1/principal-context.schema.json`: principal staff/customer con `tenant_id` opaco y scopes `owner`, `cashier`, `kitchen` o `customer`. No fija todavía transporte de autenticación, emisión de sesiones/tokens ni endpoints de login.
- Identity valida el tenant contra Profile antes de emitir un principal; `tenant_id` solo no concede acceso. No se aceptan tenant IDs del browser como autoridad.
- **Pendiente**: deployable Identity, credenciales/sesiones, endpoints autenticados, persistencia y Pact provider.
- **Validación del corte**: esquema JSON Schema Draft 2020-12 válido; ejemplo de principal staff validado. El transporte de autenticación no se ha fijado en este corte.

## Implementación por cortes
- **T1 foundation listo para revisión**: deployable Laravel/PHP, PostgreSQL privada, health checks, principal con UUID estable, tenant UUID opaco sin FK cross-service, scopes staff/customer compatibles con el contrato y email customer normalizado/único por tenant.
- No se implementaron login/registro, emisión de principal, sesiones/tokens ni decisiones de transporte de autenticación. No se copiaron ni alteraron registros legacy.
- **Migración legacy**: futuro corte con dry-run y conteo fuente/destino, mapping estable legacy ID→principal UUID, copia/verificación de tenant/email/scopes, cambio reversible de lectura y retención de origen hasta aceptación; eliminación sería una operación separada.
- **Evidencia T1**: Docker Compose `config --quiet`: exit 0; PHPUnit en SQLite en memoria: 8 tests, 15 assertions; incluye regresión de scope del tipo staff permitido pero no asignado; `git diff --check`: limpio. PostgreSQL real y migración de datos legacy: `not_run`.
