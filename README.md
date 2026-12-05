# unidad3-saas-demo

Demo SaaS académico (Unidad 3): **Laravel 13 + PostgreSQL 16 + Laravel Breeze (Blade) + Tailwind CSS v4**, todo dockerizado.

## Stack

| Componente | Detalle |
|---|---|
| Laravel / PHP | 13 / 8.4 (`php:8.4-cli-alpine`) |
| Base de datos | PostgreSQL 16 (`postgres:16-alpine`) |
| Autenticación | Laravel Breeze — stack Blade + Alpine.js |
| CSS | Tailwind CSS v4 (`@tailwindcss/vite`) |
| Frontend build | Vite 8 + Node 22 |

## Requisitos previos

- **Docker Desktop** (o Docker Engine + plugin `docker compose`) corriendo.
- No se necesita PHP, Composer ni Node instalados localmente.
- Puertos libres: `8000`, `5173`, `5432`.

## Instalación en un equipo nuevo

> Los comandos se ejecutan desde la raíz del proyecto (donde está `docker-compose.yml`).

### 1. Construir la imagen de la aplicación

```bash
docker compose build app
```

### 2. Instalar dependencias de PHP

`vendor/` es un **volumen de Docker** (filesystem nativo del contenedor, mucho más rápido que el bind mount de Windows). Siempre ejecutar:

```bash
docker compose run --rm -T app composer install
```

> La carpeta `src/apps/restaurant-web/vendor` del host queda "tapada" por el volumen: es solo referencia para el IDE y puede quedar desactualizada. Si el contenedor `app` falla con `Failed opening vendor/autoload.php`, correr el comando de arriba para poblar el volumen.

> **Windows:** si Composer falla con errores tipo `Could not delete ... vendor/composer/...` (problema conocido del bind mount), ejecutar dentro del filesystem del contenedor y copiar el resultado:
>
> ```bash
> docker compose run --rm -T app sh -c "mkdir -p /tmp/proj && cd /var/www/html && tar cf - --exclude=./node_modules . | tar xf - -C /tmp/proj && cd /tmp/proj && composer install --no-interaction && cp -a /tmp/proj/. /var/www/html/"
> ```

### 3. Configurar el entorno

Solo si falta `src/apps/restaurant-web/.env` (normalmente no va en el repo):

```bash
cp src/apps/restaurant-web/.env.example src/apps/restaurant-web/.env
```

Editar `src/apps/restaurant-web/.env` y asegurar el bloque de base de datos:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=db
DB_PORT=5432
DB_DATABASE=saas_demo
DB_USERNAME=saas
DB_PASSWORD=secret
```

Generar la key de la aplicación:

```bash
docker compose run --rm -T app php artisan key:generate
```

### 4. Levantar los servicios

```bash
docker compose up -d
```

Esto inicia:

| Servicio | Puerto | Descripción |
|---|---|---|
| `app` | `8000` | `php artisan serve` |
| `vite` | `5173` | Dev server Vite (HMR). Corre `npm install` automáticamente al iniciar |
| `db` | `5432` | PostgreSQL (`saas_demo` / `saas` / `secret`) |

### 5. Ejecutar migraciones

```bash
docker compose exec -T app php artisan migrate
```

### 6. Verificar

- App: <http://localhost:8000>
- Registro: <http://localhost:8000/register>
- Dev server Vite: <http://localhost:5173>

## Módulo de productos y pedidos

Tras ejecutar las migraciones, inicia sesión en el subdominio de una organización y usa **Products** para administrar su catálogo y **Orders** para crear y consultar pedidos. El servidor captura los precios al crear el pedido; al confirmarlo descuenta el stock dentro de una transacción. Los estados permitidos son `pending → confirmed → preparing → shipped`, con cancelación hasta `preparing` y reposición de stock cuando corresponda.

```bash
docker compose exec -T app php artisan migrate
docker compose exec -T app php artisan test --filter=OrderTest
```

Cada producto, pedido y línea pertenece a un tenant. Los formularios de pedido solo aceptan contactos y productos de la organización activa.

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

# Detener y borrar datos (reset total: BD + node_modules)
docker compose down -v
```

> En Windows/Git Bash usar siempre el flag `-T` con `exec`/`run` para evitar el error `the input device is not a TTY`. Para sesiones interactivas (`tinker`, `bash`), omitir `-T`.

## Estructura

```
unidad3-saas-demo/
├── docker-compose.yml      # servicios app / vite / db
├── docker/app/Dockerfile   # PHP 8.4 + extensiones pgsql + Node
├── src/apps/restaurant-web/ # aplicación Laravel 13
├── src/services/            # servicios Laravel independientes
├── contracts/               # contratos versionados compartidos
├── requerimientos.md       # checklist de requisitos (fuente de verdad del avance)
├── .windsurfrules          # reglas del proyecto
└── README.md
```

## Troubleshooting

| Problema | Solución |
|---|---|
| Página sin estilos / errores CORS a `localhost:5173` | Verificar `server.origin` y `server.cors` en `src/apps/restaurant-web/vite.config.js` (ya configurados); hacer hard refresh (Ctrl+F5) |
| Composer falla sobre el bind mount (Windows) | Usar el workaround de `/tmp` del paso 2 |
| Puerto ocupado | Cambiar el mapeo en `docker-compose.yml` (`"8001:8000"`, etc.) |
| Cambios en archivos no disparan HMR | Ya configurado `watch.usePolling` (interval 1s) en `vite.config.js` (necesario en Windows) |
| App lenta (requests de varios segundos) | Ya mitigado: volumen nativo para `vendor/`, opcache habilitado, `PHP_CLI_SERVER_WORKERS=4`. Si aún es lento, activar **VirtioFS** en Docker Desktop → Settings → General → file sharing |
| `Failed opening vendor/autoload.php` | El volumen `vendor` está vacío → `docker compose run --rm -T app composer install` |
| `Nothing to migrate` | Las migraciones ya corrieron; verificar tablas con `docker compose exec -T db psql -U saas -d saas_demo -c "\dt"` |
| Reset completo | `docker compose down -v && docker compose up -d` y repetir pasos 5-6 |
