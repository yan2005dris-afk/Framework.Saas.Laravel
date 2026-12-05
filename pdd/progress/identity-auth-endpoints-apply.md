# Apply evidence: Identity auth endpoints T1

- `docker build --target runtime -t identity-auth-argon-check src/services/identity && docker run --rm --entrypoint php identity-auth-argon-check -r 'echo implode(",", password_algos()), "\n"; exit(in_array("argon2id", password_algos(), true) ? 0 : 1);'` — passed; PHP 8.4.28 reports `2y,argon2i,argon2id`.
- `docker run --rm --entrypoint php identity-auth-argon-check -r '$t=microtime(true); $hash=password_hash("calibration", PASSWORD_ARGON2ID, ["memory_cost"=>19456,"time_cost"=>2,"threads"=>1]); printf("algo=%s seconds=%.3f\n", password_get_info($hash)["algoName"], microtime(true)-$t);'` — Argon2id, 0.039 s on this host.
- `LOCAL_UID=$(id -u) LOCAL_GID=$(id -g) DB_PASSWORD=test docker compose -p identity-auth-review -f src/services/identity/compose.yml --profile test run --build --rm --no-deps test` — passed, 23 tests, 118 assertions, PHP 8.4.28.
- `git diff --check` — passed.
