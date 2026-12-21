# Guía local: tenants, subdominios y datos

Esta guía aplica al entorno Docker Compose de este repositorio. Los comandos se ejecutan desde la raíz, donde está `compose.dev.yaml`.

## Arrancar la aplicación

```bash
export COMPOSE_FILE=compose.dev.yaml
./scripts/dev/up-platform.sh
```

- Aplicación: <http://localhost:8000>
- Tenants y usuarios demo: se crean con el seeder (ver abajo)
- PostgreSQL, desde el host: `localhost:5434` (base `saas_demo`, usuario `saas`, contraseña local `secret`).

El host central local es `localhost`. `APP_URL` queda en `http://localhost:8000`; no se configura con el nombre de un tenant.

## Tenants, usuarios y dominios

El tenant se identifica por el primer segmento del host. Por ejemplo, `acme.localhost` busca un tenant cuyo slug sea `acme`. `Tenant::url()` conserva el esquema y el puerto de la petición y antepone el slug. El middleware carga el tenant de cada petición y limita los datos a esa organización.

Cada usuario pertenece a un tenant. El usuario de Acme inicia sesión en Acme y el de Globex en Globex; usa el mismo puerto local:

| Organización | URL | Usuario demo | Contraseña demo |
|---|---|---|---|
| Acme Corp (`acme`) | <http://acme.localhost:8000/login> | `ana@acme.test` | `password` |
| Globex (`globex`) | <http://globex.localhost:8000/login> | `gil@globex.test` | `password` |

Estas dos cuentas se crean solo al ejecutar el seeder. Las contraseñas son públicas y sirven únicamente para desarrollo local. Además del aislamiento por tenant, la aplicación define los roles `owner`, `cashier` y `kitchen`; las policies validan el rol junto con el tenant de la petición. El propietario administra el personal y cada rol operativo tiene permisos limitados. Las funciones de pedidos públicos y reservas dependen de que sus entregas estén integradas en la rama que se ejecuta.

Esta versión no expone registro público (`/register` no tiene ruta). Para crear una organización y su primer usuario, añádelos a `src/apps/restaurant-web/database/seeders/DatabaseSeeder.php` (tenant con slug único y usuario con su `tenant_id`) y ejecuta `php artisan db:seed`. Después inicia sesión en `http://{slug}.localhost:8000/login` con ese correo y contraseña. Los correos de usuario son únicos globalmente.

Si la URL da 404, comprueba que exista el tenant y que el slug coincida con el subdominio. Los datos de ejemplo se crean con:

```bash
docker compose exec -T app php artisan db:seed
```

El seeder es repetible y crea/actualiza Acme y Globex con sus cuentas de demostración y datos de ejemplo.

## Migraciones y carga de datos

Aplicar migraciones pendientes sin borrar los datos existentes:

```bash
docker compose exec -T app php artisan migrate
```

Crear o volver a cargar los datos de demostración:

```bash
docker compose exec -T app php artisan db:seed
```

Para datos propios persistentes, crea el tenant y sus usuarios en el seeder y captura los datos desde su subdominio. Para datos reproducibles de desarrollo, añade filas a `src/apps/restaurant-web/database/seeders/DatabaseSeeder.php`, asigna los usuarios al `tenant_id` correcto y ejecuta `db:seed`. Si el seeder inserta registros que usan el aislamiento global por tenant, fija el contexto con `TenantManager` como hace el seeder existente.

## Borrar todos los datos de la aplicación y volver a sembrar

La opción habitual para reiniciar la base de la aplicación conservando los contenedores y volúmenes de dependencias es:

```bash
docker compose exec -T app php artisan migrate:fresh --seed
```

**Destructivo:** `migrate:fresh` elimina todas las tablas y su contenido, incluidas cuentas, tenants, proyectos, contactos, productos, pedidos y sesiones. Después ejecuta de nuevo todas las migraciones y carga los datos demo. No lo uses si quieres conservar datos de usuario.

Equivalente para entrar a PostgreSQL directamente por el nombre del contenedor (`saas.laravel-db`) y vaciar por completo el esquema de la aplicación:

```bash
docker exec -it saas.laravel-db psql -U saas -d saas_demo
```

En el prompt de `psql`:

```sql
DROP SCHEMA public CASCADE;
CREATE SCHEMA public AUTHORIZATION saas;
\q
```

Después recrea el esquema con Laravel y vuelve a cargar los datos demo:

```bash
docker compose exec -T app php artisan migrate --seed
```

No hace falta combinar el vaciado del esquema con `migrate:fresh`; elige un método.

### Borrar también el volumen de Docker

`docker compose down -v` borra **todos** los volúmenes de este Compose, no solo PostgreSQL: también elimina `vendor` y `node_modules`. Esto borra la base y obliga a reinstalar dependencias. Evítalo para un reset normal; usa `migrate:fresh --seed`.

## Copia de seguridad y restauración de PostgreSQL

Guarda una copia binaria en el host. Crea primero el directorio si no existe:

```bash
mkdir -p backups
docker compose exec -T db pg_dump -U saas -Fc -d saas_demo > backups/saas_demo.dump
```

Para restaurarla, primero detén cualquier uso de la aplicación. Los siguientes comandos **eliminan la base actual `saas_demo`** y la recrean antes de cargar la copia:

```bash
docker compose exec -T db dropdb -U saas --if-exists --force saas_demo
docker compose exec -T db createdb -U saas -O saas saas_demo
docker compose exec -T db pg_restore -U saas -d saas_demo --no-owner --no-privileges < backups/saas_demo.dump
```

Con `docker exec` directo, usa el nombre fijo del contenedor creado por Compose:

```bash
docker exec -i saas.laravel-db pg_dump -U saas -Fc -d saas_demo > backups/saas_demo.dump
docker exec -i saas.laravel-db dropdb -U saas --if-exists --force saas_demo
docker exec -i saas.laravel-db createdb -U saas -O saas saas_demo
docker exec -i saas.laravel-db pg_restore -U saas -d saas_demo --no-owner --no-privileges < backups/saas_demo.dump
```

Comprueba el estado y los tenants tras una carga o restauración:

```bash
docker compose exec -T app php artisan migrate:status
docker compose exec -T db psql -U saas -d saas_demo -c 'select name, slug from tenants order by slug;'
```

El archivo de backup contiene toda la información de usuarios y organizaciones: guárdalo de forma segura y no lo subas al repositorio.
