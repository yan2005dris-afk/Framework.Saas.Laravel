# Plan: Guía local de operación multitenant y base de datos Docker

Status: review

## 1. Descripción y alcance
Documentar el uso local del SaaS multitenant: acceso por subdominio, cuentas sembradas y registro de usuarios, ciclo de datos de demostración, limpieza/restauración de PostgreSQL en Docker y carga de datos nuevos. No cambiar código de la aplicación ni ejecutar operaciones destructivas sobre datos.

Tamaño estimado: S (~10-50 líneas).
Estrategia de entrega: Una guía Markdown en español en docs/local-multitenancy.md, con comandos Docker Compose actuales y advertencias explícitas sobre operaciones destructivas.

## 2. Dependencias previas
- docker-compose.yml
- src/database/seeders/DatabaseSeeder.php
- src/app/Models/Tenant.php
- src/app/Http/Middleware/ResolveTenant.php
- src/app/Http/Controllers/Auth/RegisteredUserController.php

## 3. Specs numeradas
- **S1**: Acceso y aislamiento por dominio — Explicar que el slug del tenant identifica el subdominio local (*.localhost), cada tenant tiene usuarios distintos y dar las URLs de Acme/Globex y credenciales seed verificadas.
- **S2**: Ciclo de datos local — Documentar comandos no destructivos para aplicar migraciones y seeders, cómo incorporar datos propios, y comandos explícitos para borrar/restaurar la base Postgres de Compose y repoblarla.
- **S3**: Seguridad operativa — Distinguir borrado de filas frente a eliminación del volumen; señalar qué datos se pierden y advertir que las credenciales de demo son solo locales.

## 4. Contrato de entrada
La guía aplica al entorno Docker Compose local de este repositorio.

## 5. Contrato de salida
Un documento Markdown en español con URLs, usuarios seed, comandos de migrate/seed/fresh y comandos de respaldo/restauración PostgreSQL por docker compose exec.

## 6. Seguridad y resiliencia
No mostrar secretos reales. Identificar contraseñas de demo. Marcar reset de volumen y migrate:fresh como destructivos y pedir respaldo antes de dar instrucciones de borrado.
- Destructive Testing Plan:
  No ejecutar comandos destructivos; solo documentarlos y revisar sintaxis y servicios.

## 7. Archivos afectados
- `docs/local-multitenancy.md`

## Implementación y evidencia
- Se creó `docs/local-multitenancy.md` con los subdominios y cuentas demo; se aclara que el código asocia usuarios a tenants, sin roles RBAC separados.
- Se documentaron migrate/seed, `migrate:fresh --seed`, vaciado de esquema con `docker exec`, y backup/restauración con `pg_dump`/`pg_restore`.
- Se documentó que `docker compose down -v` elimina también los volúmenes `vendor` y `node_modules`.
- Verificación: `docker compose config --quiet` pasó; `git diff --cached --check` pasó. No se ejecutaron comandos de borrado/restauración.
- Diff esperado: 191 líneas en tres archivos, por debajo del límite PDD de 600; el tamaño se volverá a comprobar contra `origin/develop` después del commit.
