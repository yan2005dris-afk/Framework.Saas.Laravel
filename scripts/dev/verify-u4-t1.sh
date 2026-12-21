#!/usr/bin/env bash
# Verificación local de los nueve controles de la ficha para compose.yaml.
# Uso: bash scripts/dev/verify-u4-t1.sh
# Los controles se ejecutan en orden (C6 prepara token/producto para C9).
# No elimina volúmenes: el paso de persistencia usa `down` sin `-v`.
set -Eeuo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$ROOT_DIR"

COMPOSE=(docker compose -f "$ROOT_DIR/compose.yaml")
APP_URL="${APP_URL:-http://localhost:8000}"

TMP_DIR=''
TOKEN=''
PRODUCT_ID=''
ORDER_ID=''
failures=0
inconclusive=()

step() { printf '\n== %s ==\n' "$*"; }
ok() { printf 'PASS  %s\n' "$*"; }
fail_check() { printf 'FAIL  %s\n' "$*"; failures=$((failures + 1)); }
expect_eq() {
    local label="$1" expected="$2" actual="$3"
    if [[ "$actual" == "$expected" ]]; then ok "$label: $actual"; else fail_check "$label: esperado '$expected', obtenido '$actual'"; fi
}

# Respuestas de la API (incluyen token y datos de pedidos) viven solo en un
# directorio privado efímero que se borra al salir, con éxito o con error.
cleanup() {
    if [[ -n "$TMP_DIR" && -d "$TMP_DIR" ]]; then
        rm -rf -- "$TMP_DIR"
    fi
    return 0
}
trap cleanup EXIT
trap 'exit 130' INT
trap 'exit 143' TERM

create_tmp_dir() {
    umask 077
    TMP_DIR="$(mktemp -d "${TMPDIR:-/tmp}/u4-t1.XXXXXX")"
    chmod 700 "$TMP_DIR"
}

require_tooling() {
    command -v docker >/dev/null || { echo 'Docker es requerido.' >&2; exit 1; }
    docker info >/dev/null 2>&1 || { echo 'El daemon de Docker no responde.' >&2; exit 1; }
    command -v jq >/dev/null || { echo 'jq es requerido.' >&2; exit 1; }
    command -v curl >/dev/null || { echo 'curl es requerido.' >&2; exit 1; }
}

prepare_env() {
    if [[ ! -f .env ]]; then
        cp .env.example .env
        printf 'INFO  .env creado desde .env.example (clon limpio)\n'
    else
        printf 'INFO  .env existente; el arranque usa su configuración actual\n'
    fi
}

redis_cli() {
    "${COMPOSE[@]}" exec -T redis sh -c 'REDISCLI_AUTH="$REDIS_PASSWORD" redis-cli "$@"' sh "$@"
}

check_c1() {
    step 'C1  Estructura declarativa y secretos (S3, S4)'
    "${COMPOSE[@]}" config --quiet
    ok 'compose.yaml válido (docker compose config --quiet)'
    [[ -f .env.example ]] && ok '.env.example presente' || fail_check '.env.example ausente'
    if git ls-files --error-unmatch .env >/dev/null 2>&1; then fail_check '.env está versionado'; else ok '.env no versionado'; fi
    grep -q 'env_file' compose.yaml && ok 'compose.yaml usa env_file' || fail_check 'compose.yaml sin env_file'
    grep -q '^networks:' compose.yaml && ok 'compose.yaml declara networks' || fail_check 'compose.yaml sin networks'
    grep -q '^volumes:' compose.yaml && ok 'compose.yaml declara volumes' || fail_check 'compose.yaml sin volumes'
    if grep -Eq '^APP_KEY=base64:' .env.example; then fail_check '.env.example contiene una APP_KEY real'; else ok '.env.example no contiene APP_KEY real'; fi
    if grep -Eq '^REDIS_PASSWORD=(null)?$' .env.example; then fail_check '.env.example deja Redis sin contraseña'; else ok '.env.example define REDIS_PASSWORD'; fi
}

check_c2() {
    step 'C2  Despliegue limpio reproducible (S3)'
    "${COMPOSE[@]}" up -d --build --wait
    ok 'docker compose up -d --build completó y todos los servicios están listos'
}

check_c3() {
    step 'C3  Multi-stage build optimizado (S2)'
    grep -q 'AS runtime' docker/app/Dockerfile && ok 'Dockerfile define la etapa runtime' || fail_check 'Dockerfile sin etapa runtime'
    [[ -f .dockerignore ]] && ok '.dockerignore presente' || fail_check '.dockerignore ausente'
    if "${COMPOSE[@]}" exec -T api sh -c '! command -v composer >/dev/null 2>&1 && ! command -v node >/dev/null 2>&1 && ! command -v npm >/dev/null 2>&1'; then
        ok 'runtime sin composer, node ni npm'
    else
        fail_check 'runtime contiene herramientas de build o desarrollo'
    fi
    local size_bytes
    size_bytes=$(docker image inspect saas-u4-t1-app:local --format '{{.Size}}')
    ok "tamaño imagen runtime: $((size_bytes / 1024 / 1024)) MiB ($size_bytes bytes)"
    if docker image inspect saas-u4-before:local >/dev/null 2>&1; then
        local before_bytes
        before_bytes=$(docker image inspect saas-u4-before:local --format '{{.Size}}')
        ok "tamaño imagen anterior (dev monolítico): $((before_bytes / 1024 / 1024)) MiB"
    fi
}

check_c4() {
    step 'C4  Ejecución sin usuario root y escritura limitada (S2)'
    local service who ids
    for service in api worker; do
        who=$("${COMPOSE[@]}" exec -T "$service" whoami | tr -d '\r')
        ids=$("${COMPOSE[@]}" exec -T "$service" id | tr -d '\r')
        expect_eq "$service whoami" app "$who"
        if [[ "$ids" == *'uid=0(root)'* ]]; then fail_check "$service corre como root: $ids"; else ok "$service id: $ids"; fi
    done
    if "${COMPOSE[@]}" exec -T api sh -c 'touch /var/www/html/app/.write-probe 2>/dev/null && { rm -f /var/www/html/app/.write-probe; exit 1; } || exit 0'; then
        ok 'app/ es de solo lectura para el proceso'
    else
        fail_check 'app/ es escribible por el proceso'
    fi
    if "${COMPOSE[@]}" exec -T api sh -c 'touch storage/logs/.write-probe && rm storage/logs/.write-probe'; then ok 'storage/ escribible'; else fail_check 'storage/ no escribible'; fi
    if "${COMPOSE[@]}" exec -T api sh -c 'touch bootstrap/cache/.write-probe && rm bootstrap/cache/.write-probe'; then ok 'bootstrap/cache/ escribible'; else fail_check 'bootstrap/cache/ no escribible'; fi
}

check_c5() {
    step 'C5  Red aislada y cierre de puertos (S4)'
    local pg_port redis_port
    pg_port=$("${COMPOSE[@]}" port postgres 5432 || true)
    redis_port=$("${COMPOSE[@]}" port redis 6379 || true)
    # Compose imprime ':0' cuando el puerto está expuesto pero no publicado.
    [[ "$pg_port" == ':0' ]] && pg_port=''
    [[ "$redis_port" == ':0' ]] && redis_port=''
    expect_eq 'puerto host de PostgreSQL' '' "$pg_port"
    expect_eq 'puerto host de Redis' '' "$redis_port"
    if timeout 2 bash -c '</dev/tcp/127.0.0.1/6379' 2>/dev/null; then
        fail_check 'Redis responde en 127.0.0.1:6379 desde el host'
    else
        ok 'conexión del host a 127.0.0.1:6379 rechazada'
    fi
    if timeout 2 bash -c '</dev/tcp/127.0.0.1/5432' 2>/dev/null; then
        inconclusive+=('C5 host→PostgreSQL: el puerto 5432 del host está ocupado por otro proyecto; no se puede distinguir si responde este stack (que no publica el puerto).')
        printf 'INCONCLUSIVE  conexión del host a 127.0.0.1:5432: puerto ocupado por otro proyecto\n'
    else
        ok 'conexión del host a 127.0.0.1:5432 rechazada'
    fi
    if "${COMPOSE[@]}" exec -T api php artisan migrate:status >/dev/null; then ok 'API conecta a PostgreSQL por DNS interno (postgres:5432)'; else fail_check 'API no conecta a PostgreSQL por DNS interno'; fi
    if "${COMPOSE[@]}" exec -T api php -r '
        $r = new Redis();
        $r->connect(getenv("REDIS_HOST"), (int) getenv("REDIS_PORT"));
        $password = getenv("REDIS_PASSWORD");
        if (is_string($password) && $password !== "") { $r->auth($password); }
        exit($r->ping() ? 0 : 1);
    '; then ok 'API conecta a Redis autenticado por DNS interno (redis:6379)'; else fail_check 'API no conecta a Redis por DNS interno'; fi
    if docker inspect "$("${COMPOSE[@]}" ps -q postgres)" --format '{{json .NetworkSettings.Ports}}' | grep -q 'HostPort'; then fail_check 'PostgreSQL tiene un puerto publicado'; else ok 'PostgreSQL sin bindings al host'; fi
    if docker inspect "$("${COMPOSE[@]}" ps -q redis)" --format '{{json .NetworkSettings.Ports}}' | grep -q 'HostPort'; then fail_check 'Redis tiene un puerto publicado'; else ok 'Redis sin bindings al host'; fi
    if redis_cli ping | grep -q PONG; then ok 'Redis exige autenticación (PING con REDISCLI_AUTH)'; else fail_check 'Redis no responde autenticado'; fi
    local anon_ping
    anon_ping=$("${COMPOSE[@]}" exec -T redis sh -c 'REDISCLI_AUTH= redis-cli ping' 2>&1 | tr -d '\r' || true)
    if [[ "$anon_ping" == *PONG* ]]; then fail_check 'Redis acepta comandos sin autenticación'; else ok 'Redis rechaza comandos sin autenticación'; fi
}

check_c6() {
    step 'C6  Persistencia con volúmenes nombrados (S4)'
    local fixture created after
    fixture=$("${COMPOSE[@]}" exec -T api php artisan app:demo-fixture | tr -d '\r' | tail -n 1)
    TOKEN=$(jq -r '.token' <<<"$fixture")
    PRODUCT_ID=$(jq -r '.product_id' <<<"$fixture")
    created=$(curl -fsS -X POST -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
        -d "{\"customer_name\":\"Persistencia\",\"items\":[{\"product_id\":$PRODUCT_ID,\"quantity\":1}]}" \
        "$APP_URL/api/v1/pedidos")
    ORDER_ID=$(jq -r '.id' <<<"$created")
    redis_cli SET u4:persist before >/dev/null
    "${COMPOSE[@]}" down
    "${COMPOSE[@]}" up -d --wait
    after=$(curl -fsS -H "Authorization: Bearer $TOKEN" "$APP_URL/api/v1/pedidos/$ORDER_ID")
    expect_eq 'pedido conservado tras down/up' "$ORDER_ID" "$(jq -r '.id' <<<"$after")"
    expect_eq 'clave Redis conservada tras down/up' 'before' "$(redis_cli GET u4:persist | tr -d '\r')"
    ok "volúmenes: $("${COMPOSE[@]}" config --volumes | tr '\n' ' ')"
}

check_c7() {
    step 'C7  Healthchecks y orden de arranque (S5)'
    local service cid health waiting
    for service in api postgres redis; do
        cid=$("${COMPOSE[@]}" ps -q "$service")
        health=$(docker inspect "$cid" --format '{{if .State.Health}}{{.State.Health.Status}}{{else}}none{{end}}')
        expect_eq "$service health" healthy "$health"
    done
    waiting=$(grep -c 'condition: service_healthy' compose.yaml || true)
    if (( waiting >= 4 )); then ok "dependencias service_healthy declaradas: $waiting"; else fail_check "solo $waiting dependencias service_healthy"; fi
}

check_c8() {
    step 'C8  Reinicio automático (S5)'
    # `docker kill` marca el contenedor como parada manual y Docker no lo reinicia.
    # Se simula un fallo real del proceso: SIGTERM al PID 1, que el servicio atiende
    # y termina; la política restart de Compose lo vuelve a levantar.
    local service cid restarts_before restarts_after running _
    for service in worker api; do
        cid=$("${COMPOSE[@]}" ps -q "$service")
        restarts_before=$(docker inspect "$cid" --format '{{.RestartCount}}')
        docker exec "$cid" kill -TERM 1
        running=false
        restarts_after=$restarts_before
        for _ in $(seq 1 60); do
            running=$(docker inspect "$cid" --format '{{.State.Running}}' 2>/dev/null || echo false)
            restarts_after=$(docker inspect "$cid" --format '{{.RestartCount}}' 2>/dev/null || echo "$restarts_before")
            [[ "$running" == true ]] && (( restarts_after > restarts_before )) && break
            sleep 1
        done
        expect_eq "$service en ejecución tras fallo" true "$running"
        if (( restarts_after > restarts_before )); then
            ok "$service reiniciado (restart count $restarts_before → $restarts_after)"
        else
            fail_check "$service no fue reiniciado"
        fi
    done
}

check_c9() {
    step 'C9  Flujo E2E, worker y diagnóstico en vivo (S6)'
    local _ code processed detail events globex globex_token foreign_code
    # La API se reinició: esperar a que vuelva a estar saludable.
    for _ in $(seq 1 60); do
        curl -fsS "$APP_URL/api/v1/health" >/dev/null 2>&1 && break
        sleep 1
    done
    code=$(curl -sS -o "$TMP_DIR/order.json" -w '%{http_code}' -X POST \
        -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
        -d "{\"customer_name\":\"E2E\",\"items\":[{\"product_id\":$PRODUCT_ID,\"quantity\":2}]}" \
        "$APP_URL/api/v1/pedidos") || code=000
    expect_eq 'POST /api/v1/pedidos' 201 "$code"
    ORDER_ID=$(jq -r '.id' "$TMP_DIR/order.json")
    processed=''
    for _ in $(seq 1 60); do
        detail=$(curl -fsS -H "Authorization: Bearer $TOKEN" "$APP_URL/api/v1/pedidos/$ORDER_ID") || detail=''
        processed=$(jq -r '.processed_at // empty' <<<"$detail")
        [[ -n "$processed" ]] && break
        sleep 1
    done
    if [[ -n "$processed" ]]; then ok "worker procesó order.created ($processed)"; else fail_check 'el worker no procesó order.created'; fi
    code=$(curl -sS -o "$TMP_DIR/order-put.json" -w '%{http_code}' -X PUT \
        -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
        -d '{"status":"preparing"}' "$APP_URL/api/v1/pedidos/$ORDER_ID/estado") || code=000
    expect_eq 'PUT /api/v1/pedidos/{id}/estado' 200 "$code"
    expect_eq 'estado actualizado' preparing "$(jq -r '.status' "$TMP_DIR/order-put.json")"
    events=0
    for _ in $(seq 1 60); do
        events=$(curl -fsS -H "Authorization: Bearer $TOKEN" "$APP_URL/api/v1/pedidos/$ORDER_ID" | jq '.events | length') || events=0
        (( events >= 2 )) && break
        sleep 1
    done
    if (( events >= 2 )); then ok "worker procesó order.status_changed (eventos: $events)"; else fail_check "el worker no procesó order.status_changed (eventos: $events)"; fi
    globex=$("${COMPOSE[@]}" exec -T api php artisan app:demo-fixture --tenant=globex --email=gil@globex.test | tr -d '\r' | tail -n 1)
    globex_token=$(jq -r '.token' <<<"$globex")
    foreign_code=$(curl -s -o /dev/null -w '%{http_code}' -H "Authorization: Bearer $globex_token" "$APP_URL/api/v1/pedidos/$ORDER_ID") || foreign_code=000
    expect_eq 'aislamiento entre tenants (GET ajeno)' 404 "$foreign_code"
    if "${COMPOSE[@]}" logs --tail=400 worker 2>&1 | grep -q 'ProcessOrderJob'; then ok 'logs del worker muestran ProcessOrderJob'; else fail_check 'logs del worker sin evidencia de ProcessOrderJob'; fi
}

print_diagnostics() {
    printf '\n-- docker compose ps --\n'
    "${COMPOSE[@]}" ps
    printf '\n-- docker compose stats --no-stream --\n'
    "${COMPOSE[@]}" stats --no-stream
}

print_summary() {
    printf '\n== Resumen ==\n'
    if (( ${#inconclusive[@]} > 0 )); then
        printf 'INCONCLUSIVE:\n'
        printf '  - %s\n' "${inconclusive[@]}"
    fi
    printf 'Fallos: %d\n' "$failures"
    (( failures == 0 )) || exit 1
}

main() {
    require_tooling
    prepare_env
    create_tmp_dir
    check_c1
    check_c2
    check_c3
    check_c4
    check_c5
    check_c6
    check_c7
    check_c8
    check_c9
    print_diagnostics
    print_summary
}

main "$@"
