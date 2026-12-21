# unidad3-saas-demo

Demo SaaS académico (Unidad 3): **Laravel 13 + PostgreSQL 16 + Laravel Breeze (Blade) + Alpine.js + Livewire 4 + Tailwind CSS v4**, todo dockerizado, con microservicios independientes conectados por Kafka.

## Dos entornos Compose

| Archivo | Uso |
|---|---|
| `compose.yaml` | Stack endurecido de U4 T1: API + Worker de colas (Redis) + PostgreSQL + Redis. Solo publica HTTP y no toca los datos del entorno de desarrollo. |
| `compose.dev.yaml` | Desarrollo completo: app con bind mounts, Vite, Kafka y los cinco microservicios. |

El resto de esta guía describe el **entorno de desarrollo**. Para el stack endurecido, sus comandos y los nueve controles de la ficha, ver [`docs/u4-t1-compose-seguro.md`](docs/u4-t1-compose-seguro.md) y `scripts/dev/verify-u4-t1.sh`.

Para volver al despliegue endurecido en la misma terminal, ejecuta `unset COMPOSE_FILE`. Ambos entornos usan el puerto 8000 por defecto.

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (`php:8.4-cli-alpine`) |
| Base de datos | PostgreSQL 16 (`postgres:16-alpine`) |
| Autenticación | Laravel Breeze — stack Blade + Alpine.js |
| Navegación | Livewire 4 (`wire:navigate`) |
| CSS | Tailwind CSS v4 (`@tailwindcss/vite`) |
| Frontend build | Vite 8 + Node 22 |

## Requisitos previos

- **Docker Engine o Docker Desktop** corriendo, con el plugin `docker compose` v2 (`docker compose version`).
- `git`, `bash` y `openssl` (el bootstrap genera claves y certificados mTLS).
- `curl` para el chequeo de salud de la plataforma.
- No se necesita PHP, Composer ni Node instalados localmente.
- Puertos libres:

| Puerto | Servicio |
|---|---|
| `8000` | App Laravel |
| `5173` | Vite (HMR) |
| `5434` | PostgreSQL de la app (dentro de Compose usa `5432`) |
| `8081` / `8082` / `8084` / `8085` | Restaurant Profile / Catalog / Inventory / Ordering |
| `8443` | Identity (HTTPS mTLS) |
| `9092` | Kafka |

> **Windows:** ejecuta los scripts `.sh` desde Git Bash o WSL.

## Levantar el proyecto en un equipo nuevo

> Todos los comandos se ejecutan desde la raíz del repositorio (donde está `compose.dev.yaml`).
>
> Como el repositorio también incluye `compose.yaml`, exporta el archivo de desarrollo antes de seguir esta guía: `export COMPOSE_FILE=compose.dev.yaml` (o añade `-f compose.dev.yaml` a cada comando `docker compose`).
>
> Crea una vez el entorno raíz (no versionado): `cp .env.example .env`. Compose toma de ahí `DB_PASSWORD` y `REDIS_PASSWORD`.

### 1. Construir la imagen de la aplicación

```bash
docker compose build app
```

### 2. Instalar dependencias de PHP

`vendor/` es un **volumen de Docker** (filesystem nativo del contenedor, mucho más rápido que el bind mount de Windows). Siempre ejecutar:

```bash
docker compose run --rm -T app composer install
```

> La carpeta `src/apps/restaurant-web/vendor` del host queda "tapada" por el volumen: es solo referencia para el IDE y puede quedar desactualizada. Si el contenedor `app` falla con `Failed opening vendor/autoload.php`, corre el comando de arriba para poblar el volumen.

> **Windows:** si Composer falla con errores tipo `Could not delete ... vendor/composer/...` (problema conocido del bind mount), ejecuta dentro del filesystem del contenedor y copia el resultado:
>
> ```bash
> docker compose run --rm -T app sh -c "mkdir -p /tmp/proj && cd /var/www/html && tar cf - --exclude=./node_modules . | tar xf - -C /tmp/proj && cd /tmp/proj && composer install --no-interaction && cp -a /tmp/proj/. /var/www/html/"
> ```

### 3. Configurar el entorno de la app

Compose interpola las credenciales desde el `.env` de la raíz (no versionado):

```bash
cp .env.example .env
```

Es obligatorio tanto para `compose.yaml` como para `compose.dev.yaml`: sin
`DB_PASSWORD`/`REDIS_PASSWORD` el arranque falla en vez de usar valores fijos.

> Si ya existía el volumen `pgdata` del entorno de desarrollo, conserva la
> contraseña con la que se inicializó: define ese mismo valor en `.env` (o
> recrea solo ese volumen de desarrollo; los volúmenes `saas_u4_t1_*` no se
> tocan).

Solo si falta `src/apps/restaurant-web/.env` (no va en el repo):

```bash
cp src/apps/restaurant-web/.env.example src/apps/restaurant-web/.env
```

Edita `src/apps/restaurant-web/.env` y asegura el bloque de base de datos:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=saas_demo
DB_USERNAME=saas
DB_PASSWORD=local-only-change-me
```

Genera la key de la aplicación:

```bash
docker compose run --rm -T app php artisan key:generate
```

### 4. Bootstrap de la plataforma y arranque

La primera vez (genera credenciales locales, certificados mTLS de Identity y la red de Docker, y levanta todo):

```bash
./scripts/dev/up-platform.sh
```

Ese script crea `.env.platform/*.env` con claves y contraseñas aleatorias únicas por servicio (permisos `0600`), certificados mTLS solo si faltan, y ejecuta `docker compose up --build --detach --wait`. El primer arranque descarga imágenes y compila servicios, así que puede tardar varios minutos.

Después del bootstrap, el día a día es:

```bash
docker compose up -d           # arrancar
docker compose up -d --build   # reconstruir tras cambios de imagen
docker compose down            # detener (conserva datos)
```

> **No borres `.env.platform/`** si ya existen volúmenes de base de datos de los microservicios: las contraseñas se generan una vez y los PostgreSQL ya inicializados no las actualizan. Si necesitas regenerarlas, borra también los volúmenes de datos correspondientes.

Esto inicia:

| Servicio | Puerto | Descripción |
|---|---|---|
| `app` | `8000` | `php artisan serve` |
| `vite` | `5173` | Dev server Vite (HMR). Corre `npm install` automáticamente al iniciar |
| `db` | `5434` (host) | PostgreSQL (`saas_demo` / `saas` / contraseña de `.env`), puerto `5432` dentro de Compose |
| `kafka` | `9092` | Broker Kafka local |
| servicios implementados | `8081`–`8085`, `8443` | Identity (mTLS), Restaurant Profile, Catalog, Inventory y Ordering, cada uno con su PostgreSQL privado |

### 5. Ejecutar migraciones

```bash
./scripts/dev/migrate-platform.sh
```

Aplica migraciones en la app y en los cinco servicios. Para migrar solo la app:

```bash
docker compose exec -T app php artisan migrate
```

### 6. Cargar datos demo

```bash
docker compose exec -T app php artisan db:seed
```

Crea/actualiza los tenants `acme` y `globex` con sus usuarios demo y datos de ejemplo. Es repetible (`firstOrCreate` / `updateOrCreate`).

### 7. Verificar

```bash
./scripts/dev/check-platform.sh
```

Debe terminar con los 7 chequeos en verde:

```
healthy: Laravel app
healthy: Kafka
healthy: Identity (mTLS)
healthy: Restaurant Profile
healthy: Catalog
healthy: Inventory
healthy: Ordering
```

URLs útiles:

| Destino | URL |
|---|---|
| App (host central) | <http://localhost:8000> |
| Tenant Acme | <http://acme.localhost:8000/login> |
| Tenant Globex | <http://globex.localhost:8000/login> |
| Menú público | <http://acme.localhost:8000/menu> |
| Reservas públicas | <http://acme.localhost:8000/reservations> |
| Vite (HMR) | <http://localhost:5173> |

Credenciales demo (creadas por el seeder):

| Organización | Email | Contraseña |
|---|---|---|
| Acme Corp (`acme`) | `ana@acme.test` | `password` |
| Globex (`globex`) | `gil@globex.test` | `password` |

> Esta versión no expone registro público (`/register` no tiene ruta): los tenants demo se crean con el seeder. Ver [`docs/local-multitenancy.md`](docs/local-multitenancy.md) para más detalle.

## Tests y assets

```bash
# Suite completa (SQLite en memoria)
docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test

# Compilar assets para producción
docker compose exec -T app npm run build
```

> Las variables `-e` son necesarias porque Compose inyecta `DB_CONNECTION=pgsql` en el contenedor y `phpunit.xml` no fuerza el override; sin ellas los tests corren contra PostgreSQL.

## Módulo de productos y pedidos

Tras ejecutar las migraciones, inicia sesión en el subdominio de una organización y usa **Products** para administrar su catálogo y **Orders** para crear y consultar pedidos. El servidor captura los precios al crear el pedido; al confirmarlo descuenta el stock dentro de una transacción. Los estados permitidos son `pending → confirmed → preparing → shipped`, con cancelación hasta `preparing` y reposición de stock cuando corresponda.

Cada producto, pedido y línea pertenece a un tenant. Los formularios de pedido solo aceptan contactos y productos de la organización activa.

## Plataforma local completa

La app monolítica, Vite, PostgreSQL, Kafka y los cinco microservicios comparten un único proyecto Compose y mantienen bases PostgreSQL independientes. Los Postgres de microservicios no publican puertos al host.

```bash
./scripts/dev/migrate-platform.sh   # migraciones de app + servicios
./scripts/dev/check-platform.sh     # healthchecks (mTLS para Identity)
./scripts/dev/down-platform.sh      # detener sin borrar datos (no usa down -v)
```

El lanzador no aplica migraciones automáticamente; hay que ejecutar `migrate-platform.sh` explícitamente. Kitchen, Delivery, Accounting y Notifications todavía no tienen runtime ejecutable en el repositorio y por eso no aparecen como contenedores. Pact Broker sigue iniciándose por separado para las pruebas de contratos.

## Comandos útiles

```bash
# Estado de los servicios
docker compose ps

# Logs en tiempo real
docker compose logs -f app
docker compose logs -f vite

# Comandos artisan / composer / npm (siempre dentro del contenedor)
docker compose exec -T app php artisan <comando>
docker compose exec -T app composer <comando>
docker compose exec -T app npm <comando>

# Consola de PostgreSQL
docker compose exec -T db psql -U saas -d saas_demo

# Detener todo
docker compose down

# Detener y borrar datos (reset total: BD + vendor + node_modules)
docker compose down -v
```

> En Windows/Git Bash usa siempre el flag `-T` con `exec`/`run` para evitar el error `the input device is not a TTY`. Para sesiones interactivas (`tinker`, `bash`), omítelo.

## Estructura

```
.
├── compose.yaml              # stack endurecido U4 T1: API + Worker + PostgreSQL + Redis
├── compose.dev.yaml        # desarrollo: app + vite + db + Kafka + microservicios
├── .env.example              # plantilla local del stack endurecido (sin secretos reales)
├── docker/app/Dockerfile     # multi-stage: dev / vendor / assets / runtime
├── src/apps/restaurant-web/  # aplicación Laravel principal
├── src/services/             # identity, restaurant-profile, catalog, inventory, ordering
├── contracts/                # contratos versionados compartidos
├── scripts/dev/              # bootstrap, migraciones, healthcheck, parada y verificación
├── docs/                     # arquitectura, producto, multitenancy y U4 T1
├── requerimientos.md         # checklist de requisitos (fuente de verdad del avance)
└── README.md
```

## Troubleshooting

| Problema | Solución |
|---|---|
| Página sin estilos / errores CORS a `localhost:5173` | Verificar `server.origin` y `server.cors` en `src/apps/restaurant-web/vite.config.js` (ya configurados); hacer hard refresh (Ctrl+F5) |
| Composer falla sobre el bind mount (Windows) | Usar el workaround de `/tmp` del paso 2 |
| `dc: command not found` | Usa `docker compose`; el alias `dc` es local de cada máquina y no forma parte del repo |
| `Bind for 0.0.0.0:8082 failed: port is already allocated` | Hay un contenedor viejo ocupando el puerto: `docker ps --format '{{.Names}} {{.Ports}}' \| grep 8082` y `docker stop <nombre>` (o cambia el mapeo en el compose correspondiente) |
| `migrate-platform.sh: Permiso denegado` | `chmod +x scripts/dev/*.sh` o `bash scripts/dev/migrate-platform.sh` |
| Tests fallan o corren contra PostgreSQL | Usa `docker compose exec -T -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: app php artisan test` |
| `Vite manifest not found` | Levanta Vite (`docker compose up -d vite`) para que escriba `public/hot`, o compila (`npm run build`) |
| `up-platform.sh` se queda esperando (`--wait`) en el primer arranque | Está descargando/compilando imágenes: espera o reintenta `./scripts/dev/up-platform.sh` |
| Cambios en archivos no disparan HMR | Ya configurado `watch.usePolling` (interval 1s) en `vite.config.js` (necesario en Windows) |
| App lenta (requests de varios segundos) | Ya mitigado: volumen nativo para `vendor/`, opcache habilitado, `PHP_CLI_SERVER_WORKERS=4`. Si aún es lento, activar **VirtioFS** en Docker Desktop → Settings → General → file sharing |
| `Failed opening vendor/autoload.php` | El volumen `vendor` está vacío → `docker compose run --rm -T app composer install` |
| `Nothing to migrate` | Las migraciones ya corrieron; verificar tablas con `docker compose exec -T db psql -U saas -d saas_demo -c "\dt"` |
| Reset completo | `docker compose down -v && docker compose up -d` y repetir los pasos 2 y 4–7 |
