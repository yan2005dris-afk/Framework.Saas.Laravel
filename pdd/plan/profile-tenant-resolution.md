# Plan: Profile tenant-only resolver for BFF authentication context

Status: plan

## 1. Descripción y alcance
Add a public, read-only tenant-by-slug resolver to Restaurant Profile so the BFF can establish a trusted tenant context for staff login without requiring a branch selection. The BFF will then pass the resolved opaque UUID to Identity over its authenticated workload channel.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Single Pull Request a `develop`.

## 2. Dependencias previas
- The existing Restaurant Profile T1 service and `restaurant-profile.yaml` contract.
- Identity uses this endpoint indirectly through the BFF; no direct Profile database access is added.

## 3. Specs numeradas
- **S1**: `GET /api/v1/tenants/{tenantSlug}` returns tenant `id`, `name`, `slug`, and regional settings (`country`, `timezone`, `currency`, `locale`) using the same opaque UUID and fallback rules as the tenant+branch endpoint.
- **S2**: Unknown tenant returns 404. The endpoint does not expose secrets or accept IDs as lookup authority; the slug is only a public locator.
- **S3**: Add success/404 feature tests and freeze the behavior in the Restaurant Profile OpenAPI contract.

## 4. Contrato de entrada
An unauthenticated GET with one tenant slug path parameter. No request body, tenant ID, or browser-provided authorization context.

## 5. Contrato de salida
HTTP 200 with the tenant's stable public UUID, name, slug, and effective regional settings; HTTP 404 for an unknown slug. The BFF can use the resolved UUID as an internal Identity request scope.

## 6. Seguridad y resiliencia
- Slugs locate resources but never authenticate or authorize. Do not expose internal incremental database IDs. Apply existing public endpoint rate limiting and safe caching policy if configured.
- The BFF must resolve the slug server-side from its validated host/session context and must not forward browser-supplied tenant IDs.

## 7. Archivos afectados
- `src/services/restaurant-profile/routes/api.php`
- `src/services/restaurant-profile/app/Http/Controllers/RestaurantProfileController.php`
- `src/services/restaurant-profile/tests/Feature/`
- `src/contracts/openapi/v1/restaurant-profile.yaml`
- `pdd/progress/servicio-restaurant-profile.md`

## Verificación
- Profile Docker PHPUnit tests, OpenAPI structural validation, Compose config, `git diff --check`.
- No database migration is expected; tenant identifiers and regional defaults already exist.
