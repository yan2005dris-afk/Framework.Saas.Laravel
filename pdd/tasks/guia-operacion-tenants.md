# Task: Guía local de operación multitenant y base de datos Docker

Slug: guia-operacion-tenants
Status: active
Date: 2026-12-04

## Context

Documentar el uso local del SaaS multitenant: acceso por subdominio, cuentas sembradas y registro de usuarios, ciclo de datos de demostración, limpieza/restauración de PostgreSQL en Docker y carga de datos nuevos. No cambiar código de la aplicación ni ejecutar operaciones destructivas sobre datos.

## Specs

S1. Acceso y aislamiento por dominio: Explicar que el slug del tenant identifica el subdominio local (*.localhost), cada tenant tiene usuarios distintos y dar las URLs de Acme/Globex y credenciales seed verificadas.
S2. Ciclo de datos local: Documentar comandos no destructivos para aplicar migraciones y seeders, cómo incorporar datos propios, y comandos explícitos para borrar/restaurar la base Postgres de Compose y repoblarla.
S3. Seguridad operativa: Distinguir borrado de filas frente a eliminación del volumen; señalar qué datos se pierden y advertir que las credenciales de demo son solo locales.

## Tasks

- [x] T1: Redactar guía operativa: Crear docs/local-multitenancy.md contrastado con Compose, middleware, URL builder y seeders actuales.
- [x] T2: Verificar comandos: Validar documentación frente a los servicios y comandos presentes sin ejecutar borrados ni reinicios destructivos.

## Log

- L1: Task scaffolded for slug "guia-operacion-tenants": Guía local de operación multitenant y base de datos Docker.
- L2: Se redactó la guía y se comprobaron las instrucciones contra la configuración Compose, el middleware, el constructor de URL, el registro y el seeder.
- L3: `docker compose config --quiet` y `git diff --cached --check` finalizaron correctamente. No se ejecutaron acciones destructivas.
