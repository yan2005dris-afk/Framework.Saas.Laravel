# Plan: Orquestar el stack local de servicios implementados

Status: progress

## 1. Descripción y alcance
Agregar un modo local de plataforma que arranque desde una sola entrada la app Laravel, Kafka y los microservicios con runtime existente: Identity, Restaurant Profile, Catalog, Inventory y Ordering. Mantener el modo simple actual de Laravel disponible para el trabajo diario.

Kitchen, Delivery, Accounting y Notifications no tienen todavía una implementación ejecutable bajo `src/services/`; no se crearán contenedores vacíos ni se fingirá que están disponibles. Pact Broker sigue siendo infraestructura de pruebas de contratos, no parte del stack de producto.

Tamaño estimado: L (~500 líneas).
Estrategia de entrega: dos PRs apilados contra `develop`, cada uno con diff menor a 600 líneas. PR1 agrega `scripts/dev/up-platform.sh` con bootstrap local seguro y orquesta los Compose independientes en orden. PR2 agrega la guía de operación, migraciones explícitas y smoke checks. No ampliar el alcance si una unidad supera 600 líneas; proponer otra división.

## 2. Dependencias previas
- Checkout actualizado y limpio basado en `develop`; el checkout actual tiene cambios locales extensos y está atrasado, así que la implementación debe hacerse en worktree aislado.
- Mantener intactas las bases y volúmenes actuales del demo y de cada microservicio.
- Los Compose de servicios ya separan sus Postgres y exponen healthchecks; Identity necesita sus certificados de desarrollo mTLS y los servicios requieren `APP_KEY`/`DB_PASSWORD`.

## 3. Specs numeradas
- **S1 — Entrada única opcional:** `scripts/dev/up-platform.sh` arranca en modo de desarrollo la app Laravel, Kafka y los cinco servicios ejecutables. El arranque Laravel existente se mantiene liviano y disponible para uso normal.
- **S2 — Orquestación sin duplicar configuración:** invocar los Compose actuales como proyectos independientes para conservar nombres de servicio, redes privadas y operación individual; el lanzador crea o reutiliza únicamente la red externa `microservices`.
- **S3 — Secretos y certificados locales:** generar una sola vez credenciales aleatorias y únicas por servicio en `.env.platform`, con permisos de usuario y path ignorado por Git; generar certificados de desarrollo de Identity mediante el script existente solo si aún no existen. No imprimir, versionar ni reutilizar credenciales locales.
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
- `./scripts/dev/up-platform.sh` levanta Laravel, Kafka, Identity, Restaurant Profile, Catalog, Inventory y Ordering desde la raíz, cada uno en su proyecto Compose y con PostgreSQL independiente.
- Guía raíz con setup, primer arranque, migraciones, health, logs y apagado seguro.
- Queda explícito qué servicios de dominio todavía no existen y qué componentes son solo para pruebas.

## 6. Seguridad y resiliencia
- Mantener Identity detrás del mTLS existente; solo generar credenciales locales desechables en carpetas ignoradas.
- No exponer puertos de Postgres privados de los microservicios ni compartir sus volúmenes.
- No editar los Compose de los servicios sin verificar que sus comandos independientes siguen funcionando.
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

## PR1 — Lanzador de plataforma

- `scripts/dev/up-platform.sh` inicia el Compose Laravel, Kafka y los cinco proyectos de servicio en orden; crea la red `microservices` cuando falta y espera a que cada Compose esté saludable.
- Genera una sola vez `.env.platform` con APP_KEY y contraseñas distintos para cada servicio (permisos 0600; ignorado por Git). Crea certificados mTLS solo cuando el directorio local de Identity está vacío; ante un directorio parcial se detiene sin sobrescribirlo.
- `scripts/dev/down-platform.sh` detiene los proyectos en orden inverso sin eliminar volúmenes ni la red compartida.
- Verificado: `bash -n`, `git diff --cached --check`, `docker compose config --quiet` en los siete manifests; lanzador probado con un Docker stub y certificados/credenciales temporales bajo `/tmp` (se verificó el orden de comandos, la creación de red, certificados y modo 0600).
- No se conectó al daemon Docker ni se levantaron contenedores durante esta validación para no interferir con las bases y servicios locales del usuario.
