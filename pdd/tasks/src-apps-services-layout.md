# Task: Reorganizar src en apps y services

Slug: src-apps-services-layout
Status: active
Date: 2026-12-05

## Context

Reubicar la aplicación Laravel activa bajo src/apps/restaurant-web y mover los contratos compartidos a contracts/ en la raíz para que src contenga únicamente apps/ y services/, actualizando rutas de runtime, CI, infraestructura y documentación. Conservar datos locales y dependencias ignoradas; no borrar contenido de usuario ni datos de base.

## Specs

S1. Reubicar la aplicación Laravel existente en `src/apps/restaurant-web` y conservar su comportamiento, entorno local, dependencias instaladas y archivos de `storage`.
S2. Reubicar los contratos versionados de `src/contracts` a `contracts/` en la raíz y actualizar todos los consumidores activos, incluidos CI, Compose, pruebas de proveedores y documentación operativa.
S3. Dejar `src/` con solo `apps/` y `services/`; no borrar ni modificar bases de datos, volúmenes Docker, secretos locales ni artefactos ignorados: moverlos intactos junto a la aplicación.
S4. Documentar la nueva topología y los comandos de instalación, desarrollo y verificación con las rutas finales.

## Tasks

- [x] T1a: Mover la aplicación Laravel y actualizar Docker Compose, instrucciones de instalación y referencias activas; conservar `.env`, `storage`, `vendor` y `node_modules`.
- [x] T1b: Mover contratos a `contracts/`, actualizar CI, Compose, defaults de `PACT_DIR` y referencias activas de servicios/documentación.
- [ ] T2: Verificar rutas de build, mount y contrato; confirmar que `src/` contiene solo `apps/` y `services/` y registrar evidencia PDD.

## Log

- L1: Task scaffolded for slug "src-apps-services-layout": Reorganizar src en apps y services.
- L2: T1a mueve los archivos versionados a `src/apps/restaurant-web` y actualiza los mounts de Compose, README, PRODUCT y referencias activas. La revisión de rutas y `docker compose config --quiet` pasan; `git diff --check` está limpio. Los datos ignorados del checkout original siguen intactos para el corte local final.
- L3: T1b mueve contratos versionados a `contracts/` y actualiza Pact CI/Compose, servicios, defaults de fixtures y documentación activa. T2 de verificación del árbol y todos los Compose queda pendiente de registrar.
