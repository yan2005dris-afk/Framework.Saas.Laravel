# Plan: Identity: registro e inicio de sesión

Status: progress

## 1. Descripción y alcance
Implementar por cortes apilados el flujo HTTP de Identity para autenticación de customers y staff por tenant, consumiendo el núcleo JWT de #42, refresh persistence de #43 y enforcement mTLS de #44.

Tamaño estimado: M (~100-400 líneas por unidad).
Estrategia de entrega: dos PRs apilados, cada uno bajo el límite duro PDD de 600 líneas. PR1 apunta a `develop` actual (incluye #43 y #44); PR2 se apila sobre PR1 y se retargetea a `develop` después de integrar PR1.

## 2. Dependencias previas
- PR #42 integrado: núcleo de JWT RS256, claims, audiencia restaurant-services y keyring.
- PR #43 integrado: sesiones y refresh tokens opacos rotativos; confirmar merge antes de implementar.
- PR #44 integrado como `93be459`: TLS mutuo en el listener de Identity con CA exclusiva del BFF.
- Aislar PHP-FPM en una red interna compartida únicamente con Nginx; el contenedor `app` no se conecta a la red externa `microservices`, para que otros servicios no puedan saltarse el ingress mTLS.
- Contrato vigente BFF↔Identity y resolución de tenant por Restaurant Profile en PR #41/#42.
- Plan padre pdd/progress/servicio-identity.md y contratos actuales en src/contracts/http.

## 3. Specs numeradas
- **S1**: Customer register/login scoped by tenant — Exponer registro e inicio de sesión de customer con unicidad de email dentro del tenant; el tenant procede del contexto autenticado/resuelto por BFF y nunca de un tenant_id autoritativo enviado por el navegador. Todo endpoint interno está detrás de mTLS y PHP-FPM no es alcanzable desde la red compartida de microservicios.
- **S2**: Staff login with separate scopes — PR2 autentica personal ya provisionado y emite exclusivamente sus scopes existentes; el request no puede crear ni elevar cuentas staff.
- **S3**: Argon2id password storage — Crear y verificar credenciales mediante Laravel Hash configurado explícitamente para Argon2id y parámetros calibrados en el contenedor objetivo; verificar soporte Argon2 en PHP y definir una migración segura de hashes legacy si aplica.
- **S4**: Refresh/logout and abuse protections — PR1 aplica throttling y anti-enumeración a customer auth. PR2 conecta refresh/logout a la rotación de refresh family, limita intentos y revoca sesiones idempotentemente.
- **S5**: Contracts and verification — PR1 cubre customer HTTP contract y features. PR2 verifica Pact HTTP en provider, staff scopes, refresh/replay/logout y `can-i-deploy`; el aislamiento PHP-FPM/mTLS quedó verificado en PR1.

## 4. Contrato de entrada
BFF interno autenticado mediante el mecanismo servicio-a-servicio aprobado; recibe contexto del tenant resuelto por Profile, actor_type/acción y credenciales. No confía en tenant_id del browser; customer registration recibe solo los campos mínimos del perfil y la contraseña.

## 5. Contrato de salida
PR1: registro customer devuelve la confirmación genérica; login customer devuelve access JWT solamente. PR2 implementa login staff y responde `TokenSet` para ambos actores; refresh rota tokens, replay revoca la familia y logout es idempotente. Errores de credenciales no revelan si una cuenta existe; scopes existentes y audience `restaurant-services` se preservan.

## 6. Seguridad y resiliencia
Hash con Laravel Hash/Argon2id, límites de concurrencia/costo calibrados para evitar DoS, límites de intentos, anti-enumeración con respuestas equivalentes, tenant isolation, scopes mínimos, secretos fuera de respuestas/logs, rotación y revocación de refresh, auditoría sin contraseñas/tokens/PII sensible. Confirmar soporte Argon2 del runtime PHP y revisar hashes legacy antes de definir compatibilidad. Mantener PHP-FPM en red interna exclusiva de app↔web para impedir que otro workload omita mTLS conectando directamente a puerto 9000.
- Destructive Testing Plan:
  Usar base PostgreSQL efímera para pruebas de proveedor; no modificar datos reales. Probar repetición/rotación y fallos en transacción con fixtures aislados; no borrar ni reiniciar contenedores o volúmenes persistentes.

## 7. Archivos afectados
- `src/services/identity/**`
- `src/contracts/http/**`
- `src/contracts/pacts/**`
- `pdd/tasks/identity-auth-endpoints.md`
- `pdd/plan/identity-auth-endpoints.md`
