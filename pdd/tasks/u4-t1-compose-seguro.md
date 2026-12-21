# Task: U4 T1 Endurecimiento y despliegue limpio de Laravel

Slug: u4-t1-compose-seguro
Status: active
Date: 2026-12-21

## Context

Orquestar el backend multitenant con PostgreSQL, Redis y Worker, conservar el desarrollo local y verificar pedidos de extremo a extremo.

## Specs

S1. Medir imágenes y documentar puertos, permisos, secretos y persistencia antes de modificar el entorno.
S2. Construir imágenes multi-stage sin Composer ni dependencias de desarrollo en runtime. Verificar con whoami e id la API y el Worker y limitar escritura a storage y bootstrap/cache.
S3. Arrancar desde un clon limpio con cp .env.example .env y docker compose up -d --build. Automatizar claves locales y migraciones sin sobrescribir datos. Mantener el entorno de desarrollo separado.
S4. Publicar solo HTTP. Usar env_file, redes bridge privadas, DNS y volúmenes nombrados para PostgreSQL y Redis. Comprobar rechazo desde el host y persistencia tras down y up.
S5. Verificar pg_isready, redis-cli ping, salud HTTP, dependencias service_healthy y recuperación automática de servicios críticos ante fallo.
S6. Probar token y tenant, POST /pedidos/, PUT /pedidos/{id}/estado y procesamiento por Worker Redis. Conservar contratos existentes y Kafka.
S7. Documentar diagrama, comandos, tamaños antes y después, ps, logs, stats y los nueve controles de la ficha. Reservar evidencias externas para los participantes reales.

## Tasks

- [x] T1: Auditoría e imágenes (S1–S2)
- [x] T2: Orquestación y recuperación (S3–S5)
- [x] T3: Pruebas y documentación (S6–S7); PR no publicado por instrucción explícita

## Log

- L1: Task scaffolded for slug "u4-t1-compose-seguro": U4 T1 Endurecimiento y despliegue limpio de Laravel.
- L2: Implementadas S1–S7 en `feat/u4-t1-compose-seguro`; verificación local 25 passed / 1 inconclusive / 0 failed (`docs/u4-t1-compose-seguro.md`). Cambios locales entregados para revisión independiente; sin PR ni publicación.
