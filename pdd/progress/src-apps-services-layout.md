# Plan: Reorganizar src en apps y services

Status: progress

## 1. Descripción y alcance
Reubicar la aplicación Laravel activa bajo src/apps/restaurant-web y mover los contratos compartidos a contracts/ en la raíz para que src contenga únicamente apps/ y services/, actualizando rutas de runtime, CI, infraestructura y documentación. Conservar datos locales y dependencias ignoradas; no borrar contenido de usuario ni datos de base.

Tamaño estimado: L (~500-800 líneas).
Estrategia de entrega: Stacked PRs sobre develop. PR1 mueve la app Laravel a src/apps/restaurant-web y adapta runtime/documentación. PR2 mueve src/contracts a contracts y actualiza CI/integraciones. Cada PR queda bajo 600 líneas de diff y se verifica en worktree aislado.

## 2. Dependencias previas
- Aprobación humana de este plan antes de mover o renombrar código.
- Mantener intactos los cambios/conflictos preexistentes del worktree; realizar la implementación en una rama/worktree limpio basado en `develop`.
- La arquitectura vigente reserva `src/apps/restaurant-web` para la aplicación web y conserva los servicios independientes en `src/services`.

## 3. Specs numeradas
- **S1**: Aplicación web — Mover los archivos rastreados de la aplicación Laravel de la raíz de `src/` a `src/apps/restaurant-web/`, integrar el README que ya existe allí, cambiar el bind mount de Compose y todas las instrucciones activas. Mover sin inspeccionar ni descartar `.env`, `storage`, `vendor`, `node_modules`, cachés y demás archivos ignorados asociados a la app.
- **S2**: Contratos compartidos — Mover `src/contracts/` a `contracts/` en la raíz; actualizar workflows, Compose de Pact y servicios, rutas de fixtures/defaults, ejemplos y documentación activa para que no queden consumidores apuntando al path anterior.
- **S3**: Límite de `src/` — Al terminar, sus únicas carpetas de primer nivel serán `apps/` y `services/`. No cambiar la ubicación de servicios ni borrar datos persistentes, volúmenes o credenciales.
- **S4**: Compatibilidad operativa — Los comandos de Docker/Artisan/Vite, los mounts y las imágenes deberán resolver la nueva raíz de la app sin cambiar rutas HTTP, puertos, variables de entorno, base PostgreSQL ni comportamiento del producto.

## 4. Contrato de entrada
Entrada: checkout `develop` limpio; app Laravel actual bajo `src/`; servicios Laravel independientes bajo `src/services/`; contratos compartidos bajo `src/contracts/`; Compose raíz, Dockerfile raíz, Pact CI/Compose y documentación con rutas vigentes. Los archivos locales ignorados se tratan como datos opacos y se preservan en la nueva ubicación.

## 5. Contrato de salida
Salida: aplicación funcional bajo `src/apps/restaurant-web/`; `contracts/` compartido en la raíz; `src/` con solo `apps/` y `services/`; referencias de build, runtime, CI, Compose y documentación actualizadas. No debe quedar ninguna referencia activa a `src/contracts` ni a la antigua raíz de la app. No se modifican contratos HTTP, reglas de negocio, rutas públicas, credenciales, datos de la BD ni volúmenes Docker.

## 6. Seguridad y resiliencia
- Preservar `.env` y su `APP_KEY` sin imprimir ni versionar su contenido; preservar `storage` completo porque puede contener archivos de usuario y estado local.
- Mantener intactos el volumen PostgreSQL `pgdata`, nombres de servicios, puertos y variables de Compose. No ejecutar `down -v`, migraciones destructivas ni resets.
- Mover, no borrar, `vendor`, `node_modules`, cachés y archivos ignorados. Antes de cada movimiento confirmar origen/destino y conservar symlinks.
- Destructive Testing Plan: usar solo un worktree Git aislado y builds/configuración Compose sin conectar ni resetear bases persistentes; para rollback revertir commits de código y devolver datos locales movidos al path anterior, sin eliminarlos.
- Verificación: escaneo de referencias activas antiguas; `docker compose config`; instalación/build de la app usando volúmenes nombrados existentes; suites del app y servicios afectados; `git diff --check`; inspección del árbol final de `src/`.

## 7. Archivos afectados
- `src/app/**`, `src/bootstrap/**`, `src/config/**`, `src/database/**`, `src/lang/**`, `src/public/**`, `src/resources/**`, `src/routes/**`, `src/tests/**` y archivos Laravel raíz hacia `src/apps/restaurant-web/`.
- `src/contracts/**` hacia `contracts/**`.
- `docker-compose.yml`, `README.md`, `PRODUCT.md`, `docker/app/**`, `.github/workflows/**`, `infra/pact/**`, `src/services/**` (referencias de contratos), `docs/**` y documentos PDD activos.
- Archivos locales ignorados de la app: `.env`, `storage/**`, `vendor/**`, `node_modules/**`, cachés y symlinks; se preservan y no forman parte del diff.

## Apply evidence — T1a

- Se movieron los archivos versionados de la app a `src/apps/restaurant-web/`; `src/services/` y `src/contracts/` permanecen en su sitio durante este primer corte.
- Se actualizaron los bind mounts de `app` y `vite` en `docker-compose.yml`, junto con README, PRODUCT y documentación PDD activa.
- `docker compose config --quiet`: passed.
- `git diff --cached --check`: passed.
- Revisión de `src/` en el corte T1a: carpetas `apps/`, `contracts/` y `services/`.
- No se ejecutó PHPUnit en este corte: el entorno host no tiene PHP y este worktree aislado no contiene las dependencias locales ignoradas; se documentará el resultado al verificar el stack completo.

## Apply evidence — T1b

- `src/contracts/` se movió a `contracts/`.
- Se actualizaron `.github/workflows/pact-provider.yml`, `infra/pact/compose.yml`, los mounts de contratos de `_template`, Identity y Ordering, y los fallbacks `PACT_DIR` de los tests.
- Se actualizaron rutas de contratos en documentación activa y tareas/revisiones PDD. Los documentos del archivo conservan sus rutas históricas.
- Verificación final de Compose, referencia a rutas antiguas, diff y ejecución de suites: pendiente.

## Apply evidence — verificación completa

- `docker compose config --quiet` en el root y Compose de Pact pasó; los Compose de `_template`, Identity y Ordering también validaron en el worktree aislado.
- `src/` quedó con únicamente `apps/` y `services/`; `contracts/` comparte ubicación raíz.
- Búsqueda de referencias: no hay consumidores de runtime apuntando a `src/contracts` ni a la antigua raíz Laravel. Quedan referencias intencionales en este plan/tarea de migración y en notas PDD históricas.
- `git diff --check` pasó.
- Suite Laravel en Docker con SQLite en memoria: 1 test pasó y 1 falló con 39 warnings. El fallo no es del movimiento: `OrderTest::test_public_catalog_is_active_and_tenant_scoped_and_guest_checkout_ignores_tampered_totals` reporta `$tenant` indefinida dentro del componente `<x-guest-layout>`; se abrió el work item `fix-guest-layout-tenant-context` para corregirlo en un PR aparte.
- Suites de servicios: template 15/15, Identity 27/27 y Ordering 8/8; todas pasaron en Docker.
