# Plan: U4 T1 Endurecimiento y despliegue limpio de Laravel

Status: plan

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
