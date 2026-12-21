# U4 T1 — Endurecimiento y despliegue limpio de Laravel

Status: review
Date: 2026-12-21
Branch: `feat/u4-t1-compose-seguro`
Specs: S1–S7 de [`pdd/progress/u4-t1-compose-seguro.md`](../pdd/progress/u4-t1-compose-seguro.md)

Este documento registra la auditoría previa (S1), la implementación (S2–S6) y la
verificación real de los nueve controles de la ficha de identificación y
validación cruzada (S7).

## 1. Resumen

- Se agregó `compose.yaml`: API Laravel, Worker de colas Redis, PostgreSQL 16 y
  Redis 7, con una sola red privada interna para datos y solo HTTP publicado.
- `compose.dev.yaml` (desarrollo: Vite, Kafka y cinco microservicios) se
  conserva; los scripts de desarrollo ahora lo seleccionan explícitamente.
- `docker/app/Dockerfile` pasó a multi-stage (`dev`, `vendor`, `assets`,
  `runtime`). El runtime no contiene Composer, Node, npm ni dependencias de
  desarrollo.
- La API y el Worker corren como usuario `app` (uid/gid 10001), con escritura
  limitada a `storage/` y `bootstrap/cache/`.
- Se añadió Redis, Worker de cola, API JWT con contexto de tenant y los
  endpoints `POST /api/v1/pedidos`, `GET /api/v1/pedidos/{id}` y
  `PUT /api/v1/pedidos/{id}/estado`. El procesamiento en segundo plano deja
  evidencia idempotente en `order_events`.
- Se agregó `scripts/dev/verify-u4-t1.sh`, que ejecuta los nueve controles contra
  el stack real.

Resultado de las verificaciones de este documento: **25 passed, 1 inconclusive,
0 failed** en la primera pasada. La corrección acotada posterior (2026-12-20)
re-ejecutó el script completo con **47 passed, 1 inconclusive, 0 failed** y
añadió **10 comprobaciones, todas passed** (§7.1). La verificación inconclusa
(conexión del host al puerto PostgreSQL) se detalla en §7 y §9.

## 2. Arquitectura del stack endurecido

```
host
└─ :8000 (único puerto publicado)
   │
   ├── api  (php artisan serve, usuario app, entrypoint)
   │    ├── red edge   (bridge, salida al host)
   │    └── red backend (bridge interna, sin gateway)
   │         ├── postgres:5432  ── volumen saas_u4_t1_postgres_data
   │         └── redis:6379     ── volumen saas_u4_t1_redis_data
   │
   └── worker (queue:work redis, usuario app)
        └── red backend ── postgres / redis por DNS interno
```

- `api` publica `8000:8000`; `worker`, `postgres` y `redis` no publican puertos
  (`expose` únicamente).
- `postgres` y `redis` viven solo en `backend`, declarada `internal: true`.
- Los nombres DNS son los de servicio: `postgres` y `redis`.
- `api` y `worker` comparten los volúmenes `app_storage` y
  `app_bootstrap_cache`; la APP_KEY local generada una vez vive en
  `app_storage`.

## 3. Auditoría previa (S1)

Medición hecha **antes** de modificar el entorno, con la imagen y el Compose
originales de la rama:

| Aspecto | Antes | Después |
|---|---|---|
| Imagen de la app | `320 MB` (`319 587 467` bytes), construida con el Dockerfile original | `258 MB` (`258 020 992` bytes) en la etapa `runtime` |
| Herramientas en runtime | Composer, Node, npm, git, unzip | Sin Composer, Node ni npm |
| Usuario del proceso | root (el Dockerfile no declaraba `USER`) | `app` uid/gid 10001 en API y Worker |
| Puertos publicados | 8000 (app), 5173 (Vite), 5434→5432 (PostgreSQL), 9092 (Kafka), 8081/8082/8084/8085 (servicios), 8443 (Identity) | Solo 8000 (API). PostgreSQL y Redis sin puerto host |
| Secretos | `DB_PASSWORD: secret` inline en el archivo de desarrollo original; `.env.platform/*.env` generados por servicio; sin `.env.example` raíz | `.env.example` raíz sin secretos reales; `.env` ignorado por Git; APP_KEY local generada y persistida en volumen |
| Persistencia | `pgdata`, `vendor`, `node_modules`, `kafka-data` y `*_pg_data` por servicio; sin Redis | `saas_u4_t1_postgres_data`, `saas_u4_t1_redis_data`, `saas_u4_t1_app_storage`, `saas_u4_t1_app_bootstrap_cache` |
| Healthchecks | PostgreSQL y microservicios; app/Vite sin healthcheck | API (HTTP + BD + Redis), PostgreSQL (`pg_isready`) y Redis (`redis-cli ping`) |

La medición previa se conservó como imagen local `saas-u4-before:local` solo
para comparar tamaños; no forma parte del repositorio.

## 4. Implementación

### 4.1 Orquestación (`compose.yaml`)

- `env_file: .env` para API y Worker. `DB_PASSWORD` y `REDIS_PASSWORD` son
  obligatorias (`${VAR:?}`): el stack falla al arrancar si no se define `.env`.
- Redis arranca con `requirepass` (el secreto llega por entorno y se escribe en
  un config temporal `0600`, no en la línea de comandos) y su healthcheck se
  autentica con `REDISCLI_AUTH`.
- `depends_on` con `condition: service_healthy` para API→PostgreSQL/Redis y
  Worker→API/PostgreSQL/Redis (5 condiciones en total).
- `restart: unless-stopped` en los cuatro servicios.
- Healthcheck de la API contra `/api/v1/health`, que comprueba PostgreSQL
  (`select 1`) y Redis (`ping`) además del proceso HTTP.
- Volúmenes nombrados explícitos para que `down`/`up` no pierdan datos.

### 4.2 Imagen multi-stage (`docker/app/Dockerfile`)

| Etapa | Contenido | Uso |
|---|---|---|
| `php-base` | Extensiones PHP compiladas; se eliminan las dependencias de compilación | Base común |
| `dev` | Composer, Node, npm, git, sqlite | `compose.dev.yaml` (`target: dev`) |
| `vendor` | `composer install --no-dev --no-scripts --optimize-autoloader` | Dependencias de producción |
| `assets` | `npm ci && npm run build` (Vite) | `public/build` |
| `runtime` | Código + vendor de producción + assets + entrypoint; `USER app` | `compose.yaml` |

`.dockerignore` excluye `.git`, `.env*`, PDFs, `vendor`, `node_modules`,
`storage`, tests y la plataforma de microservicios.

### 4.3 Arranque y claves (`docker/app/entrypoint.sh`)

1. Si `APP_KEY` está vacío, lee `storage/app/.app-key`; si no existe, genera
   `base64:` con 32 bytes aleatorios y lo guarda con permisos `0600`. La
   exclusión mutua usa `flock` sobre un descriptor: el kernel libera el bloqueo
   si el proceso muere y nadie borra un lock ajeno.
2. Ejecuta `package:discover` si `bootstrap/cache/packages.php` no existe.
3. Solo con `RUN_MIGRATIONS=true` (API) ejecuta `php artisan migrate --force`,
   idempotente y sin borrar datos.
4. `exec` del comando del servicio.

### 4.4 API, tenant y Worker

- `App\Support\Jwt`: JWT HS256 firmado con `APP_KEY`; claims `sub`,
  `tenant_id`, `tenant_slug`, `role`, `iat`, `exp`, `jti`.
- `App\Http\Middleware\AuthenticateApiToken`: valida firma/expiración, carga
  usuario y tenant, fija `TenantManager` y `Auth`, y limpia el contexto al
  terminar. El tenant **solo** procede del token.
- `App\Services\OrderCreator`: lógica compartida con el flujo web (precios del
  servidor, bloqueo de stock, centavos).
- `App\Jobs\ProcessOrderJob`: job encolado en Redis; escribe de forma idempotente
  `order_events (order_id, event)` con `processed_at`.
- Comandos de desarrollo: `app:issue-token` y `app:demo-fixture`.

### 4.5 Desarrollo preservado

`compose.dev.yaml` mantiene app, Vite, PostgreSQL, Kafka y los cinco
microservicios. Los scripts de plataforma usan `-f compose.dev.yaml`
explícito para que la presencia de `compose.yaml` no cambie el entorno diario.

## 5. Comandos

### Stack endurecido (U4 T1)

```bash
cp .env.example .env
docker compose up -d --build
docker compose ps
docker compose logs -f api worker
docker compose down          # conserva volúmenes
docker compose down -v       # solo reset deliberado; no se usó
```

### Datos y token de prueba

```bash
docker compose exec -T api php artisan app:demo-fixture
# {"tenant_id":1,"tenant_slug":"acme","user_id":1,"product_id":1,"token":"..."}
```

### API

```bash
TOKEN='<token>'
curl -fsS -X POST http://localhost:8000/api/v1/pedidos \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"customer_name":"E2E","items":[{"product_id":1,"quantity":2}]}'
curl -fsS -H "Authorization: Bearer $TOKEN" http://localhost:8000/api/v1/pedidos/5
curl -fsS -X PUT http://localhost:8000/api/v1/pedidos/5/estado \
  -H "Authorization: Bearer $TOKEN" -H 'Content-Type: application/json' \
  -d '{"status":"preparing"}'
```

### Verificación completa

```bash
bash scripts/dev/verify-u4-t1.sh
```

### Desarrollo (sin cambios de flujo)

```bash
export COMPOSE_FILE=compose.dev.yaml
./scripts/dev/up-platform.sh
./scripts/dev/migrate-platform.sh
./scripts/dev/check-platform.sh
./scripts/dev/down-platform.sh
unset COMPOSE_FILE
```

## 6. Flujo E2E observado (S6)

`POST /api/v1/pedidos` (token de `acme`, producto del mismo tenant, cantidad 2):

```json
{
  "id": 5, "status": "pending", "total": "20.00", "inventory_reserved": true,
  "customer": {"id": 5, "name": "E2E", "email": null, "phone": null},
  "items": [{"product_id": 1, "product": "U4 E2E Product", "quantity": 2, "unit_price": "10.00", "subtotal": "20.00"}],
  "events": [], "processed_at": null, "created_at": "2026-12-21T02:25:30+00:00"
}
```

`PUT /api/v1/pedidos/5/estado` con `{"status":"preparing"}` → HTTP 200,
`status: preparing`.

`GET /api/v1/pedidos/5` después del Worker:

```json
{
  "id": 5, "status": "preparing", "total": "20.00",
  "events": [
    {"event": "order.created", "processed_at": "2026-12-21T02:25:31+00:00"},
    {"event": "order.status_changed", "processed_at": "2026-12-21T02:25:32+00:00"}
  ],
  "processed_at": "2026-12-21T02:25:32+00:00"
}
```

Con un token de `globex`, `GET /api/v1/pedidos/5` devuelve **404** (aislamiento
entre tenants).

## 7. Informe de verificación (S7)

Entorno: Linux x86_64, Docker Engine 29.10.2, Docker Compose 5.8.1, fecha
2026-12-21. No hay job de CI ejecutado en esta rama; la salida completa de cada
comando se reproduce en §8 y el script reproducible es
[`scripts/dev/verify-u4-t1.sh`](../scripts/dev/verify-u4-t1.sh).

| ID | Specs | ¿Requerido? | Comando / job | Exit o resultado | Salida observada | Estado |
|---|---|---|---|---|---|---|
| V01 | S3, S4 | Sí | `docker compose -f compose.yaml config --quiet` | 0 | sin salida | passed |
| V02 | S1, S3 | Sí | `git ls-files --error-unmatch .env`; inspección de `.env.example` | 1 (no versionado) | `.env` no versionado; `.env.example` sin `APP_KEY` real | passed |
| V03 | S2, S3 | Sí | `docker compose up -d --build --wait` | 0 | api/postgres/redis healthy; worker arriba | passed |
| V04 | S2 | Sí | `docker compose exec -T api sh -c '! command -v composer && ! command -v node && ! command -v npm'` | 0 | runtime sin Composer/Node/npm | passed |
| V05 | S1, S7 | Sí | `docker image inspect saas-u4-before:local` / `saas-u4-t1-app:local` | 0 | `319 587 467` → `258 030 336` bytes (≈246 MiB) | passed |
| V06 | S2 | Sí | `docker compose exec -T api whoami; id` | 0 | `app`; `uid=10001(app) gid=10001(app)` | passed |
| V07 | S2 | Sí | `docker compose exec -T worker whoami; id` | 0 | `app`; `uid=10001(app) gid=10001(app)` | passed |
| V08 | S2 | Sí | Sondas de escritura en `app/`, `storage/logs`, `bootstrap/cache` | 0 | `app/` solo lectura; `storage` y `bootstrap/cache` escribibles | passed |
| V09 | S4 | Sí | `docker compose port postgres 5432`; `docker compose port redis 6379`; `docker inspect .NetworkSettings.Ports` | 0 (`:0`) | Sin puerto host ni `HostPort` para PostgreSQL/Redis | passed |
| V10 | S4 | Sí | `timeout 2 bash -c '</dev/tcp/127.0.0.1/6379'` | 1 | Conexión rechazada | passed |
| V11 | S4 | Sí | `timeout 2 bash -c '</dev/tcp/127.0.0.1/5432'` | 0 | Responde un PostgreSQL ajeno al stack (puerto 5432 del host ocupado) | inconclusive |
| V12 | S4 | Sí | `docker compose exec -T api php artisan migrate:status` | 0 | API conecta a `postgres:5432` por DNS interno | passed |
| V13 | S4 | Sí | `docker compose exec -T api php -r '... Redis ... auth() ... ping()'` | 0 | API conecta a `redis:6379` por DNS interno con autenticación | passed |
| V14 | S4 | Sí | Crear pedido; `docker compose down`; `up -d --wait`; consultar pedido y clave Redis | 0 | Pedido `4` y clave `before` intactos | passed |
| V15 | S5 | Sí | `docker compose exec postgres pg_isready`; `exec redis redis-cli ping`; health de la API | 0 | `accepting connections`; `PONG`; API `healthy` | passed |
| V16 | S5 | Sí | `grep -c 'condition: service_healthy' compose.yaml` | 0 | 5 dependencias | passed |
| V17 | S5 | Sí | `docker exec worker kill -TERM 1` y espera de recuperación | 0 | restart count `0 → 1`; worker en ejecución | passed |
| V18 | S5 | Sí | `docker exec api kill -TERM 1` y espera de recuperación | 0 | restart count `0 → 1`; API healthy | passed |
| V19 | S6 | Sí | `POST /api/v1/pedidos` con Bearer token | 201 | Pedido creado para el tenant del token | passed |
| V20 | S6 | Sí | `PUT /api/v1/pedidos/5/estado` `{"status":"preparing"}` | 200 | `status: preparing` | passed |
| V21 | S6 | Sí | Poll de `GET /api/v1/pedidos/5` hasta `processed_at` y `events` | 0 | `order.created` y `order.status_changed` procesados por el Worker | passed |
| V22 | S6 | Sí | `GET /api/v1/pedidos/5` con token de `globex` | 404 | Sin acceso al pedido de otro tenant | passed |
| V23 | S6, regresión | Sí | `vendor/bin/phpunit` | 0 | 66 tests, 292 aserciones, 1 skipped preexistente | passed |
| V24 | S3 | Sí | `docker compose -f compose.dev.yaml config --quiet` y `--services` | 0 | 19 servicios: app, vite, db, Kafka y 5 microservicios con sus DB/web | passed |
| V25 | S5, S7 | Sí | `docker compose ps` | 0 | api/postgres/redis `(healthy)`; worker `Up` | passed |
| V26 | S6, S7 | Sí | `docker compose logs worker`; `docker compose stats --no-stream` | 0 | `ProcessOrderJob ... DONE`; consumo estable (ver §8) | passed |

Recuento de la primera pasada (V01–V26): **26 entradas: 25 passed, 1
inconclusive, 0 failed**. La entrada V11 queda visible como requisito con
evidencia no resuelta.

### Notas de verificación

- V11 es inconcluso por el entorno, no por el stack: el puerto 5432 del host lo
  ocupa otro proyecto. La evidencia de que este stack no lo publica es V09
  (`docker compose port` → `:0` y `NetworkSettings.Ports` sin `HostPort`).
- `docker kill` marca el contenedor como parada manual y Docker no lo reinicia
  (comportamiento documentado de Docker). V17/V18 simulan un fallo real del
  proceso con `SIGTERM` al PID 1; la política `restart: unless-stopped` lo
  recupera automáticamente.
- V23 se ejecutó con `vendor/bin/phpunit`; el único test omitido es
  `ReservationConcurrencyTest`, que exige `RESERVATION_CONCURRENCY_TEST=1`
  contra un PostgreSQL aislado (condición preexistente, no introducida aquí).
  `php artisan test` marca además advertencias por `file_get_contents(/app/.env)`
  cuando se ejecuta fuera del stack de desarrollo, sin fallos de tests.
- El stack de desarrollo no se levantó completo en esta sesión para no tocar
  las bases existentes del usuario ni chocar con el puerto 8000 del stack
  endurecido; V24 valida su configuración completa.

### 7.1 Verificación de la corrección acotada (2026-12-20)

Entorno: el mismo equipo Linux x86_64, Docker Engine 29.10.2 y Docker Compose
5.8.1. No hay job de CI en la rama: todos los comandos se ejecutaron localmente.
`bash scripts/dev/verify-u4-t1.sh` se ejecutó completo después de los cambios:
**47 PASS, 1 INCONCLUSIVE (host→5432, V11), 0 FAIL**.

| ID | Specs | ¿Requerido? | Comando / job | Exit o resultado | Salida observada | Estado |
|---|---|---|---|---|---|---|
| V27 | S3, S4 | Sí | `docker compose -f compose.yaml --env-file /dev/null config --quiet` | 1 | `required variable DB_PASSWORD is missing a value`; `required variable REDIS_PASSWORD is missing a value` | passed |
| V28 | S4 | Sí | Dentro de `redis`: `REDISCLI_AUTH="$REDIS_PASSWORD" redis-cli ping` y `REDISCLI_AUTH= redis-cli ping` | 0 / `NOAUTH` | `PONG` autenticado; sin contraseña responde `NOAUTH Authentication required` | passed |
| V29 | S2, S3 | Sí | 3 contenedores concurrentes con `APP_KEY_FILE` compartido y `cat` del archivo | 0 | 3 salidas idénticas; 1 clave única; `-rw------- 10001 10001`; stderr vacío | passed |
| V30 | S3 | Sí | `docker compose exec -T -e APP_ENV=production api php artisan app:demo-fixture --email=blocked@example.test` | 1 | `app:demo-fixture solo se ejecuta en local o testing.` | passed |
| V31 | S3 | Sí | Fixture en local y `Hash::check('password', $user->password)` | 0 | `{"password_is_password":false,"tenant_id":3}` | passed |
| V32 | S3, S4 | Sí | `ls -d /tmp/u4-t1.* /tmp/u4-order*.json` tras la ejecución | 2 (sin coincidencias) | Directorio efímero borrado por `trap`; artefactos previos `/tmp/u4-order*.json` eliminados | passed |
| V33 | S6, regresión | Sí | `vendor/bin/phpunit` dentro de la imagen `dev` | 0 | 66 tests, 292 aserciones, 1 skipped preexistente, 0 fallos | passed |
| V34 | S3, S7 | Sí | `env PWD=<tmp> docker compose -f compose.dev.yaml config --quiet` y `config --services` | 0 | Configuración válida; 19 servicios de desarrollo | passed |
| V35 | S6, regresión | Sí | `grep -rn 'function fromCents\|function toCents' src/apps/restaurant-web/app src/apps/restaurant-web/database` | 0 | Solo `app/Support/Money.php` define ambas; 8 usos de `Money::` | passed |
| V36 | S2–S7 | Sí | `bash scripts/dev/verify-u4-t1.sh` | 0 | 47 PASS, 1 INCONCLUSIVE (V11), 0 FAIL; C1–C9 completos | passed |

Recuento de esta corrección: **10 passed, 0 failed, 0 inconclusive** además del
V11 inconcluso ya registrado. V33 incluye además las aserciones de que los jobs
de pedido se despachan con `afterCommit`.

## 8. Tamaños, `ps`, logs y stats

### 8.1 Tamaños antes y después

```
saas-u4-before:local   320MB   (319 587 467 bytes, 305 MiB)
saas-u4-t1-app:local   258MB   (258 030 336 bytes, 246 MiB)
saas-u4-t1-dev:local   312MB   (etapa dev, con Composer/Node)
```

Reducción del runtime respecto de la imagen anterior: **19,3 %**.

### 8.2 `docker compose ps`

```
NAME                    IMAGE                  SERVICE    STATUS                  PORTS
saas-u4-t1-api-1        saas-u4-t1-app:local   api        Up (healthy)            0.0.0.0:8000->8000/tcp, [::]:8000->8000/tcp
saas-u4-t1-postgres-1   postgres:16-alpine     postgres   Up (healthy)            5432/tcp
saas-u4-t1-redis-1      redis:7-alpine         redis      Up (healthy)            6379/tcp
saas-u4-t1-worker-1     saas-u4-t1-app:local   worker     Up                      8000/tcp
```

`5432/tcp` y `6379/tcp` son puertos `expose` visibles entre contenedores, no
bindings al host (V09).

### 8.3 Logs del Worker

```
worker-1  |   2026-12-21 02:25:28 Worker STOPPED Interrupted
worker-1  |   2026-12-21 02:25:31 App\Jobs\ProcessOrderJob ....... RUNNING
worker-1  |   2026-12-21 02:25:31 App\Jobs\ProcessOrderJob ... 34.79ms DONE
worker-1  |   2026-12-21 02:25:32 App\Jobs\ProcessOrderJob ....... RUNNING
worker-1  |   2026-12-21 02:25:32 App\Jobs\ProcessOrderJob ... 19.96ms DONE
```

`Worker STOPPED Interrupted` corresponde al fallo simulado de V17 y su
reinicio automático posterior.

### 8.4 `docker compose stats --no-stream`

```
NAME                    CPU %     MEM USAGE / LIMIT     MEM %     NET I/O           BLOCK I/O        PIDS
saas-u4-t1-worker-1     0.05%     41.03MiB / 14.82GiB   0.27%     29.9kB / 159kB    0B / 0B          1
saas-u4-t1-api-1        0.01%     74.39MiB / 14.82GiB   0.49%     80.5kB / 66.4kB   0B / 0B          2
saas-u4-t1-postgres-1   0.01%     29.46MiB / 14.82GiB   0.19%     70.4kB / 77.9kB   7.9MB / 565kB    7
saas-u4-t1-redis-1      0.39%     12.56MiB / 14.82GiB   0.08%     170kB / 26.3kB    2.53MB / 111kB   6
```

## 9. Los nueve controles de la ficha

| N.° | Control | Estado | Evidencia |
|---|---|---|---|
| 1 | Estructura declarativa y secretos | passed | V01, V02; `compose.yaml` con services/networks/volumes/env_file; `.env` ignorado |
| 2 | Despliegue limpio reproducible | passed | V03; `.env` creado desde `.env.example` antes de `up --build` |
| 3 | Multi-stage build optimizado | passed | V04, V05; etapas `vendor`/`assets`/`runtime`, `.dockerignore` |
| 4 | Ejecución sin usuario root | passed | V06–V08; `app` uid 10001; escritura solo en `storage`/`bootstrap/cache` |
| 5 | Red aislada y cierre de puertos | inconclusive | V09, V10, V12, V13; V11 inconcluso por el host (§7) |
| 6 | Persistencia con volúmenes nombrados | passed | V14; PostgreSQL y Redis con volúmenes nombrados, sin bind mounts de código |
| 7 | Healthchecks y orden de arranque | passed | V15, V16; API/PG/Redis healthy y 5 condiciones `service_healthy` |
| 8 | Reinicio automático (resiliencia) | passed | V17, V18; `restart: unless-stopped` y recuperación tras fallo del proceso |
| 9 | Flujo E2E y diagnóstico en vivo | passed | V19–V22, V26; JWT+tenant, POST/PUT, Worker Redis, logs y stats |

## 10. Evidencias externas reservadas a los participantes reales

La ficha pide datos de personas y de una máquina ajena que esta sesión no puede
producir. Quedan explícitamente **not_run**:

| Evidencia | Estado | Motivo |
|---|---|---|
| Autor del proyecto / informe | not_run | Requiere el participante real |
| URL del repositorio propio | not_run | Requiere el participante real |
| Revisor asignado (despliegue en máquina ajena) | not_run | Requiere el participante real |
| Estudiante verificado | not_run | Requiere el participante real |
| URL del repositorio verificado | not_run | Requiere el participante real |
| Entorno de despliegue limpio (SO, Docker, fecha) | not_run | Solo se dispone de este equipo Linux; falta la máquina ajena |
| Capturas de terminal de la ficha | not_run | La evidencia de esta sesión es texto reproducible; las capturas las aportan los participantes |
| Resultado final de la auditoría (Aprobado / con observaciones / Rechazado) | not_run | Depende de la auditoría cruzada real |

## 11. Limitaciones y trabajo restante

1. **V11 inconcluso**: no se puede probar el rechazo del host al puerto 5432
   mientras otro proyecto lo ocupe. En un host con 5432 libre, el mismo comando
   del script debe dar conexión rechazada; el stack no lo publica (V09).
2. **Evidencias externas**: ver §10. La validación en máquina ajena y las
   firmas de participantes quedan fuera de esta entrega.
3. **`php artisan serve`**: el runtime usa el servidor embebido de Laravel para
   mantener el arranque local simple. Para producción real se recomendaría
   PHP-FPM + Nginx, pero no se añadió para no cambiar el contrato actual.
4. **Base de datos de desarrollo**: los datos preexistentes del usuario no se
   tocaron; el stack endurecido usa volúmenes con nombres propios.
5. **CI**: no hay job de CI específico para este stack en la rama; la
   verificación es local y reproducible con el script.
6. **Despacho de jobs**: los jobs se publican dentro de la transacción con
   `afterCommit`, de modo que nunca se encolan para un pedido revertido. Queda
   la ventana mínima entre el commit y el callback si el proceso muere en ese
   instante, o si Redis no está disponible; un outbox con reconciliación
   periódica cerraría ese caso y no se añadió en esta unidad.

## Verificación posterior a la segunda revisión

Se validó la longitud de la clave de firma y se cambió la generación local para publicar la clave mediante un cambio de nombre atómico. PHPUnit en la imagen dev registró 69 pruebas, 295 aserciones, una omisión y cero fallos. Tras reconstruir con `docker compose -f compose.yaml up -d --build --wait`, el Worker ejecutó correctamente la siguiente comprobación con UID y GID 10001.

```sh
docker compose -f compose.yaml exec -T worker sh -ec 'id; test -w storage && test -w bootstrap/cache && test ! -w app && test ! -w routes'
```

El registro de eventos conserva el último estado procesado por tipo de evento. No representa un historial completo. El despacho tras confirmar la transacción no garantiza entrega si Redis falla en ese instante. Las contraseñas de la plantilla son públicas y exclusivas para la demostración local. Sustituirlas antes de inicializar cualquier entorno compartido y restringir los permisos de .env.
