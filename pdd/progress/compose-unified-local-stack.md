# Plan: Orquestar el stack local de servicios implementados

Status: progress

## 1. Descripción y alcance
Agregar un modo local de plataforma que arranque desde una sola entrada la app Laravel, Kafka y los microservicios con runtime existente: Identity, Restaurant Profile, Catalog, Inventory y Ordering. Mantener el modo simple actual de Laravel disponible para el trabajo diario.

Kitchen, Delivery, Accounting y Notifications no tienen todavía una implementación ejecutable bajo `src/services/`; no se crearán contenedores vacíos ni se fingirá que están disponibles. Pact Broker sigue siendo infraestructura de pruebas de contratos, no parte del stack de producto.

Tamaño estimado: L (~500 líneas).
Estrategia de entrega: dos PRs apilados contra `develop`, cada uno con diff menor a 600 líneas. PR1 integra los manifests de los servicios en el Compose raíz, evita colisiones de nombres y agrega bootstrap local seguro. PR2 agrega la guía de operación, migraciones explícitas y smoke checks. No ampliar el alcance si una unidad supera 600 líneas; proponer otra división.

## 2. Dependencias previas
- Checkout actualizado y limpio basado en `develop`; el checkout actual tiene cambios locales extensos y está atrasado, así que la implementación debe hacerse en worktree aislado.
- Mantener intactas las bases y volúmenes actuales del demo y de cada microservicio.
- Los Compose de servicios ya separan sus Postgres y exponen healthchecks; Identity necesita sus certificados de desarrollo mTLS y los servicios requieren `APP_KEY`/`DB_PASSWORD`.

## 3. Specs numeradas
- **S1 — Entrada única opcional:** `scripts/dev/up-platform.sh` arranca en modo de desarrollo la app Laravel, Kafka y los cinco servicios ejecutables. El arranque Laravel existente se mantiene liviano y disponible para uso normal.
- **S2 — Orquestación sin colisiones:** incluir los Compose de servicios en el proyecto raíz, con nombres de servicio y redes privadas únicos; conservar la red externa `microservices` y los nombres de volúmenes de bases existentes.
- **S3 — Secretos y certificados locales:** generar una sola vez credenciales aleatorias y únicas por servicio en `.env.platform/<servicio>.env`, con permisos 0600 y path ignorado por Git; generar certificados de desarrollo de Identity mediante el script existente solo si aún no existen. No imprimir, versionar ni reutilizar credenciales locales.
- **S4 — Persistencia:** conservar nombres/volúmenes de PostgreSQL independientes y puertos HTTP actuales. `up`, reinicio y `down` normal no borran volúmenes.
- **S5 — Verificación:** validar cada Compose, arrancar con `--wait`, comprobar healthchecks y smoke checks HTTP/mTLS; documentar migraciones explícitas sin ejecutar migraciones destructivas desde el lanzador.
- **S6 — Límite de alcance:** no añadir servicios ficticios para Kitchen, Delivery, Accounting o Notifications; documentarlos como no implementados hasta que tengan runtime.

## 4. Contrato de entrada
- Repositorio en `develop` limpio y actualizado.
- Docker Compose v2, OpenSSL y Bash.
- Variables locales iniciales; el lanzador genera claves APP_KEY y contraseñas de bases de datos por servicio, solo para desarrollo.
- Puertos locales disponibles para la app, Vite, Kafka e interfaces HTTP existentes.

## 5. Contrato de salida
- El modo Laravel simple se levanta como hoy.
- `./scripts/dev/up-platform.sh` levanta Laravel, Kafka, Identity, Restaurant Profile, Catalog, Inventory y Ordering desde la raíz, en un solo proyecto Compose y con PostgreSQL independiente por servicio.
- Guía raíz con setup, primer arranque, migraciones, health, logs y apagado seguro.
- Queda explícito qué servicios de dominio todavía no existen y qué componentes son solo para pruebas.

## 6. Seguridad y resiliencia
- Mantener Identity detrás del mTLS existente; solo generar credenciales locales desechables en carpetas ignoradas.
- No exponer puertos de Postgres privados de los microservicios ni compartir sus volúmenes.
- Mantener los manifests Compose individuales utilizables y validar la composición agregada desde la raíz.
- No ejecutar `down -v`, `migrate:fresh`, reset de DB ni eliminar certificados/volúmenes existentes.
- Verificar que nombres de servicio duplicados no creen colisiones y que el arranque parcial pueda recuperarse sin perder datos.

## 7. Archivos afectados
- `scripts/dev/up-platform.sh`
- `.gitignore` para credenciales locales generadas
- `README.md` y posiblemente README de microservicios
- `src/services/{identity,catalog,inventory,ordering,restaurant-profile}/compose.yml` solo si la orquestación exige renombrar servicios o factorizar redes
- `infra/kafka/compose.yml` solo para alinear red/healthcheck con el orquestador
- `scripts/dev/**` para bootstrap local y smoke checks si son necesarios
- `.env.example` / documentación de variables; jamás incluir secretos reales
- `pdd/tasks/compose-unified-local-stack.md` y el documento de esta etapa PDD

## PR1 — Compose raíz y bootstrap

- `docker-compose.yml` incluye Kafka y los cinco servicios; después del bootstrap, `dc up --build -d` arranca todo como un único proyecto Compose.
- Los nombres de servicio/redes privadas se distinguen y los nombres de volúmenes PostgreSQL existentes se preservan.
- El bootstrap genera `.env.platform/<servicio>.env` con claves y passwords únicos (permisos 0600), prepara mTLS de Identity y crea/reutiliza `microservices`.
- `scripts/dev/down-platform.sh` detiene el proyecto raíz sin eliminar volúmenes.
- Verificado: `bash -n`, `git diff --cached --check`, `docker compose config --quiet` en los siete manifests; lanzador probado con un Docker stub y certificados/credenciales temporales bajo `/tmp` (se verificó el orden de comandos, la creación de red, certificados y modo 0600).
- No se conectó al daemon Docker ni se levantaron contenedores durante esta validación para no interferir con las bases y servicios locales del usuario.

## PR2 — Operación y documentación

- `scripts/dev/migrate-platform.sh` aplica migraciones de forma explícita a la app y a cada servicio; el arranque no modifica el esquema automáticamente.
- `scripts/dev/check-platform.sh` comprueba `/up`, Kafka y los cinco endpoints de salud; Identity se verifica con el certificado cliente de desarrollo.
- La guía raíz documenta puertos, configuración generada, credenciales locales, migraciones y apagado con volúmenes preservados. Se corrigió además el puerto host de PostgreSQL del demo a `5434`.
- Se agregó el alias de red `restaurant-profile-web` para que la URL por defecto del Catalog resuelva Restaurant Profile en `microservices`.
- Verificado: configuración Compose de los siete manifests; alias de red y `PROFILE_SERVICE_URL` coinciden; sintaxis Bash; los comandos migrate/check se probaron con stubs; `git diff --check` pasa.
- Pendiente T4: ejecutar el stack real y sus endpoints en un entorno aislado. No se levantaron contenedores ni se tocaron bases locales durante esta implementación porque los Compose conservan nombres de proyecto, puertos y volúmenes persistentes.
