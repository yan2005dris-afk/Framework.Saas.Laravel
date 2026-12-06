# Plan: Orquestar el stack local de servicios implementados

Status: progress

## 1. Descripción y alcance
Hacer que `docker compose up --build -d` desde la raíz inicie la app Laravel, Kafka y los microservicios con runtime existente: Identity, Restaurant Profile, Catalog, Inventory y Ordering. El primer arranque requiere un bootstrap local para generar env files privados y certificados de Identity; después el comando raíz levanta todo directamente.

Kitchen, Delivery, Accounting y Notifications no tienen todavía una implementación ejecutable bajo `src/services/`; no se crearán contenedores vacíos ni se fingirá que están disponibles. Pact Broker sigue siendo infraestructura de pruebas de contratos, no parte del stack de producto.

Tamaño estimado: L (~500 líneas).
Estrategia de entrega: dos PRs apilados contra `develop`, cada uno con diff menor a 600 líneas. PR1 integra los Compose al archivo raíz, elimina colisiones de nombres/redes y agrega bootstrap de primera ejecución. PR2 agrega migraciones explícitas, checks y guía de operación. No ampliar el alcance si una unidad supera 600 líneas; proponer otra división.

## 2. Dependencias previas
- Checkout actualizado y limpio basado en `develop`; el checkout actual tiene cambios locales extensos y está atrasado, así que la implementación debe hacerse en worktree aislado.
- Mantener intactas las bases y volúmenes actuales del demo y de cada microservicio.
- Los Compose de servicios ya separan sus Postgres y exponen healthchecks; Identity necesita sus certificados de desarrollo mTLS y los servicios requieren `APP_KEY`/`DB_PASSWORD`.

## 3. Specs numeradas
- **S1 — Arranque raíz:** los archivos existentes se incluyen desde `docker-compose.yml`; después del bootstrap, el comando literal `docker compose up --build -d` levanta todos los runtimes implementados.
- **S2 — Nombres y aislamiento:** renombrar servicios y redes internas para evitar colisiones al combinarlos en un proyecto; conservar la red externa `microservices`, los puertos y nombres explícitos de volúmenes ya usados por cada servicio.
- **S3 — Secretos y certificados locales:** `scripts/dev/up-platform.sh` genera una sola vez `.env.platform/<service>.env` con claves y passwords aleatorios únicos por servicio, permisos `0600` y path ignorado por Git; crea certificados mTLS solo si el directorio local está vacío. Crea o reutiliza la red `microservices` y luego ejecuta el mismo Compose raíz. Nunca imprimir ni versionar credenciales.
- **S4 — Persistencia:** conservar nombres/volúmenes de PostgreSQL independientes y puertos HTTP actuales. `up`, reinicio y `down` normal no borran volúmenes.
- **S5 — Verificación:** validar cada Compose, arrancar con `--wait`, comprobar healthchecks y smoke checks HTTP/mTLS; documentar migraciones explícitas sin ejecutar migraciones destructivas desde el lanzador.
- **S6 — Límite de alcance:** no añadir servicios ficticios para Kitchen, Delivery, Accounting o Notifications; documentarlos como no implementados hasta que tengan runtime.

## 4. Contrato de entrada
- Repositorio en `develop` limpio y actualizado.
- Docker Compose v2 con `include`, OpenSSL y Bash.
- Primer arranque con `scripts/dev/up-platform.sh`; las ejecuciones posteriores pueden usar directamente `dc up --build -d`.
- Puertos locales disponibles para la app, Vite, Kafka e interfaces HTTP existentes.

## 5. Contrato de salida
- `./scripts/dev/up-platform.sh` prepara secretos/certificados/red y levanta el Compose raíz.
- Después del bootstrap, `docker compose up --build -d` desde la raíz levanta Laravel, Vite, PostgreSQL, Kafka, Identity, Restaurant Profile, Catalog, Inventory y Ordering en una sola invocación.
- Cada microservicio conserva su propia base PostgreSQL y su volumen persistente, aunque los contenedores pertenezcan al proyecto raíz Compose.
- Guía raíz con setup, primer arranque, migraciones, health, logs y apagado seguro.
- Queda explícito qué servicios de dominio todavía no existen y qué componentes son solo para pruebas.

## 6. Seguridad y resiliencia
- Mantener Identity detrás del mTLS existente; solo generar credenciales locales desechables en carpetas ignoradas.
- No exponer puertos de Postgres privados de los microservicios ni combinar sus redes de base de datos.
- Mantener env files por servicio para evitar compartir APP_KEY/passwords entre runtimes.
- No ejecutar `down -v`, `migrate:fresh`, reset de DB ni eliminar certificados/volúmenes existentes.
- Verificar que nombres de servicio duplicados no creen colisiones y que el arranque parcial pueda recuperarse sin perder datos.

## 7. Archivos afectados
- `docker-compose.yml` y los Compose de los servicios ejecutables
- `scripts/dev/up-platform.sh`
- `.gitignore` para credenciales locales generadas
- `README.md` y posiblemente README de microservicios
- `src/services/{identity,catalog,inventory,ordering,restaurant-profile}/compose.yml` solo si la orquestación exige renombrar servicios o factorizar redes
- `infra/kafka/compose.yml` solo para alinear red/healthcheck con el orquestador
- `scripts/dev/**` para bootstrap local y smoke checks si son necesarios
- `.env.example` / documentación de variables; jamás incluir secretos reales
- `pdd/tasks/compose-unified-local-stack.md` y el documento de esta etapa PDD

## PR1 — Compose raíz y bootstrap

- `docker-compose.yml` incluye los Compose existentes con keys de servicio y redes privadas únicas; `dc up --build -d` opera el stack completo.
- `scripts/dev/up-platform.sh` genera env files privados, crea certificados mTLS si faltan y prepara la red antes de invocar el Compose raíz.
- Volúmenes por servicio conservan sus nombres anteriores; `dc down` no los borra.
- Verificado: Compose config y scripts con stubs; no levantar servicios reales sobre volúmenes locales persistentes.
