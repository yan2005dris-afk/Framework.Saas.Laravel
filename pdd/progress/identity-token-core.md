# Plan: Identity signed access tokens and refresh-token storage

Status: progress

## 1. Descripción y alcance
Implement the cryptographic and persistence foundation required by the merged BFF↔Identity auth contract. This is a non-HTTP cut: it adds token issuance and refresh-session primitives with tests, while registration/login/refresh/logout routes and mTLS enforcement remain in the following implementation cut.

Tamaño estimado: M (~300-500 líneas; hard PR cap 600).
Estrategia de entrega: Single Pull Request a `develop`.

## 2. Dependencias previas
- Identity T1 foundation and PR #41 auth contract are merged.
- Restaurant Profile tenant-only resolver (PR #40) is merged.
- Use `firebase/php-jwt` 7.2.2, which supports PHP 8+, RS256, and key IDs; avoid hand-rolled JWT encoding. Source: [Packagist package](https://packagist.org/packages/firebase/php-jwt) and [official README](https://github.com/googleapis/php-jwt).

## 3. Specs numeradas
- **S1**: Issue access JWTs signed with RS256 using the maintained JWT library. Require a configured RSA private key of at least 2048 bits, active `kid`, issuer and exact `restaurant-services` audience. Default TTL is 300 seconds; make key path, issuer, key ID and TTL configurable, fail startup/issuance closed if required key material is missing. Update the merged OpenAPI contract to require the exact common audience.
- **S1a**: Configure public verification keys by `kid`. Keep old public keys available for at least the maximum access-token lifetime plus clock-skew allowance after rotation; the JWKS discovery endpoint is a later cut.
- **S2**: Store refresh sessions as a family row plus one row per opaque token, each containing only SHA-256 hash, expiry and consumed/revoked state. Generate tokens from 32 random bytes encoded base64url. Default family TTL is 30 days from login (absolute, not sliding) and configurable; each rotated token expires at the family expiry.
- **S3**: Rotation is single-use and transactional. A valid unused token is consumed and replaced in the same transaction. Reuse of a consumed token revokes the entire family. Logout by raw token is idempotent. Use row locks on PostgreSQL; document SQLite test limits for concurrent races. Rotated tokens retain the original family expiry; update OpenAPI to state `refresh_expires_in` reports remaining seconds.
- **S4**: No HTTP route/controller, credential registration/login, rate limiter or mTLS proxy wiring is added in this cut. Those are a subsequent cut that consumes these primitives.

## 4. Contrato de entrada
Internal PHP services receive a principal UUID, tenant UUID, actor type and server-assigned scopes when issuing access JWTs. The issuer uses the configured common audience `restaurant-services`, which every consumer must validate exactly. Refresh operations receive the raw refresh token only in memory; no browser or client API is introduced here.

## 5. Contrato de salida
Access JWT claims conform to `src/contracts/http/identity-v1.yaml` and `principal-context.schema.json`. Refresh persistence supports opaque one-time token rotation and family revocation required by the HTTP contract.

## 6. Seguridad y resiliencia
- Allowlist RS256; never select algorithm from untrusted JWT headers. Require `kid` and configured issuer/audience/expiry. Keep verification keys keyed by `kid`; retain retired public keys for the maximum access lifetime plus clock skew. Do not log secrets or raw tokens.
- Refresh token hashes use SHA-256 because tokens have 256 bits of random entropy; compare/look up by fixed-length hash. Store all token hashes in the family to detect replay after rotation.
- Rotation and replay handling must be atomic. PostgreSQL concurrency behavior needs a separate test gate; SQLite alone does not prove row-lock semantics.

## 7. Archivos afectados
- `src/services/identity/composer.json` and lockfile
- `src/services/identity/config/`, `app/`, `database/migrations/`, `tests/`
- `src/contracts/http/identity-v1.yaml`
- `pdd/progress/servicio-identity.md`

## Implementación por PRs
- **PR JWT/access**: firma RS256, configuración `kid`/issuer/audience/TTL y keyring público. No añade refresh persistence ni rutas HTTP.
- **PR refresh**: sesiones/familias, hashes y rotación atómica/replay/logout internos; depende del corte JWT por compartir configuración y contrato. No añade rutas HTTP.

### Evidencia PR JWT/access
- Docker PHPUnit: **15 tests, 57 assertions**; Compose `--profile test config --quiet`: exit 0; `git diff --check`: limpio.
- Review independiente: sin blockers. Audiencia restringida a `restaurant-services`; emisor reconsulta el principal persistido antes de incluir tenant/scopes.
- Pandorx PR-size: **451/600 líneas**; supera la recomendación orientativa de 400, pero queda debajo del límite estricto.

### Evidencia PR refresh
- Docker PHPUnit: **19 tests, 73 assertions**; Compose `--profile test config --quiet`: exit 0; `git diff --check`: limpio.
- La prueba SQLite no valida la concurrencia real de `SELECT ... FOR UPDATE` en PostgreSQL; ese gate queda not_run y se mantiene explícito.
- Review independiente del corte anterior sin blockers; el ajuste de `refresh_expires_in` con mínimo de 1 segundo tiene regresión de borde.
- PR #43 abierto. Pandorx PR-size: **407/600 líneas**; supera por poco la recomendación orientativa de 400, bajo el límite estricto.

## Verificación
- Identity Docker PHPUnit test profile, Compose config, `git diff --check`, Pandorx PR-size (limit 600) and independent review for each PR.
- PostgreSQL concurrency test is required before claiming race-safe production behavior; if the local test profile remains SQLite-only, record PostgreSQL concurrency as not_run.
