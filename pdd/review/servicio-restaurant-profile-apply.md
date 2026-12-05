# Restaurant Profile T3 schema apply evidence

Status: review

## Scope

- Freeze the HTTP contract for opaque table QR resolution and owner table/QR management.
- Persist branch-scoped tables and QR credential hashes with composite foreign keys preventing cross-tenant branch/table associations.
- Store no raw QR secret. The subsequent API cut returns a newly generated secret once and resolves it from a request body.

## Verification

| Check | Result |
|---|---|
| `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=profile-test docker compose -p profile-table-qr -f src/services/restaurant-profile/compose.yml --profile test run --build --rm --no-deps test` | Passed: 12 tests, 34 assertions, PHP 8.4.28 |
| `DB_PASSWORD=profile-test docker compose -f src/services/restaurant-profile/compose.yml config -q` | Passed |
| `jq empty src/services/restaurant-profile/composer.json` | Passed |
| `git diff --check` | Passed |
| OpenAPI semantic lint | Not run; no Redocly/Spectral/OpenAPI linter is installed in this environment |
