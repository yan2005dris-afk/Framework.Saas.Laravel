# Restaurant Profile T3b API apply evidence

Status: review

## Scope

- Verify Identity access JWTs locally (RS256, `kid`, issuer, exact audience, required claims, actor type and scopes).
- Add owner-only table list/create and QR rotate/revoke endpoints scoped to the authenticated tenant.
- Resolve QR credentials from the POST body, persist only SHA-256 hashes, return uniform 404 for invalid/expired/revoked/inactive credentials, and rate-limit public resolution.
- Configure read-only Identity public-key mounts and safe cache stores for throttling.

## Verification

| Check | Result |
|---|---|
| Docker PHPUnit suite | Passed: 17 tests, 95 assertions, PHP 8.4.28; public throttling exercised with the database cache store |
| Docker Compose test profile config | Passed |
| `jq empty src/services/restaurant-profile/composer.json` | Passed |
| `git diff --check` | Passed |
| Pact provider verification | Not run: no consumer pact for Restaurant Profile exists yet; add it with BFF/Ordering integration |
| PostgreSQL-specific integration | Not run; persistence API tests use SQLite, while T3a covers composite constraints in SQLite |

## Review fixes

- The one-time `qr_token` response is readable in OpenAPI; `writeOnly` is reserved for request-body tokens.
- QR throttling uses the service PostgreSQL database cache (`cache` and `cache_locks` migrations), so replicas share the counter.
