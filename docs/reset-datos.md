# Reiniciar datos y migraciones de la plataforma

Comandos para borrar la data de un microservicio concreto, de varios o de toda la
plataforma, y volver a aplicar las migraciones. Todos se ejecutan **desde la raíz
del repositorio**.

> ⚠️ Todos los comandos de este documento son **destructivos** para los datos de
> desarrollo. No hay copia de seguridad automática. Si quieres conservar algo:
> `docker compose exec -T db pg_dump -U saas -Fc -d saas_demo > backups/saas_demo.dump`

## Qué almacena cada servicio

Cada servicio tiene su propio PostgreSQL y su propio volumen. La aplicación
principal no comparte base con ninguno de ellos.

| Servicio | Contenedor de BD | Volumen | Base / usuario |
|---|---|---|---|
| App principal | `db` (`saas.laravel-db`) | `frameworksaaslaravel_pgdata` | `saas_demo` / `saas` |
| identity | `identity-db` | `identity_identity_pg_data` | `identity` / `identity` |
| restaurant-profile | `restaurant-profile-db` | `restaurant-profile_restaurant_profile_pg_data` | `restaurant_profile` / `restaurant_profile` |
| catalog | `catalog-db` | `catalog_catalog_pg_data` | `catalog` / `catalog` |
| inventory | `inventory-db` | `inventory_inventory_pg_data` | `inventory` / `inventory` |
| ordering | `ordering-db` | `ordering_ordering_pg_data` | `ordering` / `ordering` |
| Kafka (opcional) | `kafka` | `kafka_kafka-data` | datos del broker |

Las contraseñas de los microservicios son aleatorias y viven en
`.env.platform/<servicio>.env`. La de la app es `secret` (definida en
`docker-compose.yml` para desarrollo).

Los volúmenes `frameworksaaslaravel_vendor` y
`frameworksaaslaravel_node_modules` **no contienen datos**: son dependencias.

---

## Opción A (recomendada): `migrate:fresh`

Borra todas las tablas del servicio y vuelve a ejecutar todas sus migraciones.
Mantiene contenedores y volúmenes, así que es la vía más rápida.

Requiere la plataforma en marcha:

```bash
docker compose up -d
```

### Un solo servicio

```bash
# App principal (incluye datos demo)
docker compose exec -T app php artisan migrate:fresh --seed

# identity
docker compose exec -T identity-app php artisan migrate:fresh --force

# restaurant-profile
docker compose exec -T restaurant-profile-app php artisan migrate:fresh --force

# catalog
docker compose exec -T catalog-app php artisan migrate:fresh --force

# inventory
docker compose exec -T inventory-app php artisan migrate:fresh --force

# ordering
docker compose exec -T ordering-app php artisan migrate:fresh --force
```

### Varios o todos a la vez

```bash
# App + los cinco servicios
docker compose exec -T app php artisan migrate:fresh --seed
for s in identity restaurant-profile catalog inventory ordering; do
  docker compose exec -T "$s-app" php artisan migrate:fresh --force
done
```

### Solo volver a aplicar migraciones (sin borrar)

```bash
./scripts/dev/migrate-platform.sh
```

---

## Opción B: borrar la base completa de un servicio

Elimina el volumen PostgreSQL del servicio: la base desaparece y se crea de cero
con la contraseña de `.env.platform` al volver a levantar el contenedor.

```bash
# Ejemplo con identity
docker compose stop identity-app identity-web identity-db
docker compose rm -f identity-app identity-web identity-db
docker volume rm identity_identity_pg_data

docker compose up -d identity-db identity-app identity-web
docker compose exec -T identity-app php artisan migrate --force
```

Sustituye `identity` por `restaurant-profile`, `catalog`, `inventory` u
`ordering`. Para la app principal:

```bash
docker compose stop app vite db
docker compose rm -f app vite db
docker volume rm frameworksaaslaravel_pgdata

docker compose up -d db app vite
docker compose exec -T app php artisan migrate --seed
```

---

## Opción C: borrar la data de toda la plataforma

### C1. Borrar solo las bases (conserva dependencias)

```bash
docker compose down
docker volume rm \
  frameworksaaslaravel_pgdata \
  identity_identity_pg_data \
  restaurant-profile_restaurant_profile_pg_data \
  catalog_catalog_pg_data \
  inventory_inventory_pg_data \
  ordering_ordering_pg_data

# Opcional: reiniciar también Kafka (temas y offsets)
# docker volume rm kafka_kafka-data

docker compose up -d
./scripts/dev/migrate-platform.sh
docker compose exec -T app php artisan db:seed
./scripts/dev/check-platform.sh
```

### C2. Reset total con `down -v`

Borra **todos** los volúmenes del proyecto: bases, Kafka, `vendor` y
`node_modules`. Después hay que reinstalar dependencias.

```bash
docker compose down -v

docker compose run --rm -T app composer install
docker compose up -d --build

./scripts/dev/migrate-platform.sh
docker compose exec -T app php artisan db:seed
./scripts/dev/check-platform.sh
```

> Si además borras `.env.platform/`, los servicios generarán contraseñas nuevas
> al arrancar. No borres `.env.platform` conservando los volúmenes de base de
> datos: las contraseñas guardadas en los PostgreSQL ya inicializados no
> cambiarían y los servicios no podrían conectarse.

---

## Verificar que todo quedó bien

```bash
# Contenedores arriba
docker compose ps

# Migraciones aplicadas
docker compose exec -T app php artisan migrate:status
docker compose exec -T identity-app php artisan migrate:status
docker compose exec -T restaurant-profile-app php artisan migrate:status
docker compose exec -T catalog-app php artisan migrate:status
docker compose exec -T inventory-app php artisan migrate:status
docker compose exec -T ordering-app php artisan migrate:status

# Salud de la plataforma (7 chequeos)
./scripts/dev/check-platform.sh
```

Credenciales demo tras `db:seed`:

| Organización | URL | Email | Contraseña |
|---|---|---|---|
| Acme Corp | <http://acme.localhost:8000/login> | `ana@acme.test` | `password` |
| Globex | <http://globex.localhost:8000/login> | `gil@globex.test` | `password` |

## Notas

- Los tests (`php artisan test`) usan SQLite en memoria: no tocan estas bases.
- Los servicios no tienen seeders; solo la app principal tiene datos demo.
- `migrate:fresh` no toca los volúmenes de Kafka: si reinicias las bases pero no
  Kafka, los mensajes antiguos del broker siguen ahí (los consumidores nuevos
  los ignoran por offset, pero conviene saberlo).
