# Apply evidence: Identity auth endpoints T1

- `docker build --target runtime -t identity-auth-argon-check src/services/identity && docker run --rm --entrypoint php identity-auth-argon-check -r 'echo implode(",", password_algos()), "\n"; exit(in_array("argon2id", password_algos(), true) ? 0 : 1);'` — passed; PHP 8.4.28 reports `2y,argon2i,argon2id`.
- `docker run --rm --entrypoint php identity-auth-argon-check -r '$t=microtime(true); $hash=password_hash("calibration", PASSWORD_ARGON2ID, ["memory_cost"=>19456,"time_cost"=>2,"threads"=>1]); printf("algo=%s seconds=%.3f\n", password_get_info($hash)["algoName"], microtime(true)-$t);'` — Argon2id, 0.039 s on this host.
- `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=test docker compose -p identity-auth-review -f src/services/identity/compose.yml --profile test run --build --rm --no-deps test` — passed, 23 tests, 118 assertions, PHP 8.4.28.
- `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=test docker compose -p identity-auth-lifecycle -f src/services/identity/compose.yml --profile test run --build --rm --no-deps test` — passed, including the Identity/BFF Pact provider verification; 27 tests, 163 assertions, PHP 8.4.28.
- `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=test docker compose -p identity-auth-lifecycle -f src/services/identity/compose.yml --profile test run --build --rm --no-deps test` — passed after adding provider states for valid customer login, staff login, and refresh rotation; all 8 Pact interactions and 27 tests/165 assertions pass on PHP 8.4.28.
- `jq empty src/contracts/pacts/restaurant-web-identity-http.json && git diff --check` — passed; Pact v3 integer matcher covers the refresh lifetime that decreases by elapsed seconds.
- Runtime Composer install retains `--ignore-platform-req=ext-ffi` because the Docker build resolves dev dependencies before omitting them; Pact's test-only FFI requirement must not become a PHP runtime extension requirement. The runtime image does not install the Pact verifier.
- Refresh/logout apply per-token limits (10/30 requests per minute) plus a shared 600/min service ceiling to bound traffic across distinct or invalid token values.
- Pact uses provider name `identity-http` consistently in the pact file, verifier configuration, and CI `can-i-deploy` participant.
- `git diff --check` — passed for PR2.
- `jq empty src/contracts/pacts/restaurant-web-identity-http.json` — passed.
- `git diff --check` — passed.
