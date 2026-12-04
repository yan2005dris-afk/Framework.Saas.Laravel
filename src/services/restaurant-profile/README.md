# Restaurant Profile service

Laravel 13/PHP 8.4 service owning tenant and branch identity and regional defaults. Each branch may override the tenant's country, timezone, currency and locale. Public resolution uses tenant and branch slugs; database IDs supplied by a browser are never used to select a tenant.

## Local run

Start the shared `microservices` Docker network first, then:

```sh
export APP_KEY="base64:$(openssl rand -base64 32 | tr -d '\n')"
export DB_PASSWORD="choose-a-local-password"
docker compose -p restaurant-profile -f src/services/restaurant-profile/compose.yml up -d --build --wait
docker compose -p restaurant-profile -f src/services/restaurant-profile/compose.yml exec -T app php artisan migrate --force
curl --fail http://localhost:8081/up
curl --fail http://localhost:8081/api/v1/health
```

The PostgreSQL container has no published port and joins only the service's internal `private-db` network. Set distinct credentials and a managed private network/secret store in each deployment environment. The named volume persists this service's data independently.

Profile lookup: `GET /api/v1/tenants/{tenantSlug}` resolves the tenant's opaque UUID and regional defaults for BFF context establishment. `GET /api/v1/tenants/{tenantSlug}/branches/{branchSlug}` resolves a branch under that tenant and applies branch-level regional overrides; a branch slug belonging to another tenant does not resolve. Slugs are public locators only. The browser must not supply tenant IDs as authority, and the BFF passes the resolved UUID to Identity only over its authenticated workload channel. Admin write operations are intentionally not exposed until the Identity principal/scopes contract is available.

## Verify

```sh
LOCAL_UID="$(id -u)" LOCAL_GID="$(id -g)" DB_PASSWORD=test docker compose -p restaurant-profile -f src/services/restaurant-profile/compose.yml --profile test run --build --rm test
```
