# Task: Orquestar el stack local de servicios implementados

Slug: compose-unified-local-stack
Status: active
Date: 2026-12-06

## Context

Definir un arranque local unificado desde la raíz del repositorio para Laravel, infraestructura y microservicios que ya tienen implementación. Mantener bases aisladas, red compartida y configuración de desarrollo segura. No crear servicios vacíos para dominios sin código.

## Specs

S1. Arranque completo opcional: desde la raíz, ofrecer `scripts/dev/up-platform.sh` para arrancar la app Laravel, Kafka y los microservicios ejecutables que ya existen, conservando también el arranque simple de la app.

S2. Servicios incluidos: Identity, Restaurant Profile, Catalog, Inventory y Ordering, cada uno con su PostgreSQL aislado. Kitchen, Delivery, Accounting y Notifications no se representarán como contenedores vacíos; quedan fuera hasta tener implementación ejecutable.

S3. Dependencias locales: crear o reutilizar la red compartida, generar los certificados mTLS de desarrollo que Identity necesita y documentar las variables requeridas sin versionar secretos ni claves privadas.

S4. Persistencia y puertos: conservar los volúmenes de cada base y los puertos actuales; no borrar ni resetear datos al subir o bajar el stack.

S5. Verificación: validar la configuración completa, estado saludable, endpoints de health y que el arranque Laravel simple siga funcionando por separado.

## Tasks

- [x] T1: Agregar un lanzador local que invoque los Compose independientes en orden, sin duplicar sus definiciones.
- [x] T2: Automatizar prerrequisitos locales seguros (red y certificados efímeros) y generar credenciales únicas de desarrollo por servicio en un archivo ignorado.
- [ ] T3: Documentar comandos de subida, migraciones, estado/logs y apagado que preserven volúmenes.
- [ ] T4: Validar config, healthchecks y regresión del Compose Laravel básico.

## Log

- L1: Task scaffolded for slug "compose-unified-local-stack": Orquestar el stack local de servicios implementados.
