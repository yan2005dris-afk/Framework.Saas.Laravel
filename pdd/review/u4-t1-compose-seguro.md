# Plan: U4 T1 Endurecimiento y despliegue limpio de Laravel

Status: review
Revision: 2

## 1. Descripción y alcance
Orquestar el backend multitenant con PostgreSQL, Redis y Worker, conservar el desarrollo local y verificar pedidos de extremo a extremo.

Tamaño estimado: L (~500-800 líneas).
Estrategia de entrega: Work Units de imágenes, orquestación y pruebas integradas en un único PR a main.

## 2. Dependencias previas
- Docker Compose y proyecto U3 T4. Usar datos y volúmenes de prueba aislados.

## 3. Specs numeradas
- **S1**: Medir imágenes y documentar puertos, permisos, secretos y persistencia antes de modificar el entorno.
- **S2**: Construir imágenes multi-stage sin Composer ni dependencias de desarrollo en runtime. Verificar con whoami e id la API y el Worker y limitar escritura a storage y bootstrap/cache.
- **S3**: Arrancar desde un clon limpio con cp .env.example .env y docker compose up -d --build. Automatizar claves locales y migraciones sin sobrescribir datos. Mantener el entorno de desarrollo separado.
- **S4**: Publicar solo HTTP. Usar env_file, redes bridge privadas, DNS y volúmenes nombrados para PostgreSQL y Redis. Comprobar rechazo desde el host y persistencia tras down y up.
- **S5**: Verificar pg_isready, redis-cli ping, salud HTTP, dependencias service_healthy y recuperación automática de servicios críticos ante fallo.
- **S6**: Probar token y tenant, POST /pedidos/, PUT /pedidos/{id}/estado y procesamiento por Worker Redis. Conservar contratos existentes y Kafka.
- **S7**: Documentar diagrama, comandos, tamaños antes y después, ps, logs, stats y los nueve controles de la ficha. Reservar evidencias externas para los participantes reales.

## 4. Contrato de entrada
Clon limpio, Docker Compose y plantilla de entorno raíz sin secretos reales.

## 5. Contrato de salida
Un PR a main con despliegue reproducible, pruebas y README. Registrar resultados y limitaciones reales.

## 6. Seguridad y resiliencia
- Probar primero los fallos de configuración actuales. Evitar bind mounts de código y secretos en imágenes o logs. Probar aislamiento entre tenants y no eliminar volúmenes existentes.

## 7. Archivos afectados
- compose.yaml, docker-compose.yml, .env.example, .gitignore, docker/, infra/, Dockerfile y .dockerignore de los servicios involucrados, rutas y colas Laravel, scripts de prueba y README.md.

## 8. Implementación y evidencia (2026-12-21)

- S1: auditoría previa registrada en `docs/u4-t1-compose-seguro.md` §3 (imagen 320 MB, puertos 8000/5173/5434/9092/8081-8085/8443, root, `DB_PASSWORD: secret` inline, volúmenes existentes).
- S2: `docker/app/Dockerfile` multi-stage (`dev`, `vendor`, `assets`, `runtime`); runtime sin Composer/Node/npm; API y Worker como `app` (uid 10001); escritura limitada a `storage/` y `bootstrap/cache/`.
- S3: `compose.yaml` + `.env.example` raíz; `cp .env.example .env && docker compose up -d --build` funciona; APP_KEY local generada una vez y persistida; `migrate --force` idempotente en el entrypoint; `docker-compose.yml` conservado.
- S4: solo 8000 publicado; `env_file`; red `backend` interna; DNS `postgres`/`redis`; volúmenes nombrados; persistencia verificada tras `down`/`up`.
- S5: `pg_isready`, `redis-cli ping` y `/api/v1/health` healthy; 5 `service_healthy`; API y Worker recuperados tras fallo del proceso.
- S6: JWT HS256 + tenant, `POST /api/v1/pedidos`, `GET /api/v1/pedidos/{id}`, `PUT /api/v1/pedidos/{id}/estado`, `ProcessOrderJob` en cola Redis, aislamiento entre tenants; contratos y Kafka intactos; suite 64 tests / 282 aserciones / 0 fallos (1 skipped preexistente).
- S7: `docs/u4-t1-compose-seguro.md` con diagrama, comandos, tamaños, ps, logs, stats, informe por check y los nueve controles; `scripts/dev/verify-u4-t1.sh` reproducible.

Verificación de los nueve controles: 25 passed, 1 inconclusive (conexión host→5432 ocupada por otro proyecto), 0 failed. Evidencias externas de participantes reales: not_run (§10 del documento).

## 9. Revisión y memoria

Linajes Pandorx 1bbe03c705778992 y 0200ce821cb846a9 en estado escalated. La segunda ejecución registró 47 comprobaciones correctas, una inconclusa y cero fallos. Tras corregir el manejo de APP_KEY se ejecutaron 69 pruebas con 295 aserciones, una omitida y cero fallos. Pendientes V11, clon externo y validación de contratos Kafka en ejecución. Sin archivar ni cerrar decisiones.
