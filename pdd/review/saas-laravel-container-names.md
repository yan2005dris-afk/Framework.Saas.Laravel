# Plan: Renombrar contenedores Docker Compose para SaaS Laravel

Status: review

## 1. Descripción y alcance
Actualizar solo container_name en docker-compose.yml para los servicios app, vite y db, usando el prefijo saas.laravel y los sufijos de servicio. Eliminar el conflicto con contenedores antiguos unidad3-* al ejecutar docker compose up. Mantener nombres de servicios, puertos, volúmenes persistentes, configuración de base de datos e imágenes. Verificar docker compose config y confirmar con docker compose ps los nombres nuevos; no borrar contenedores ni volúmenes anteriores.

Tamaño estimado: S (~10-50 líneas).
Estrategia de entrega: Cambio local acotado; validar configuración y recreación de servicios conservando volúmenes.

## 2. Dependencias previas
- Ninguna

## 3. Specs numeradas
- **S1**: Renombrar contenedores Docker Compose para SaaS Laravel — Actualizar solo container_name en docker-compose.yml para los servicios app, vite y db, usando el prefijo saas.laravel y los sufijos de servicio. Eliminar el conflicto con contenedores antiguos unidad3-* al ejecutar docker compose up. Mantener nombres de servicios, puertos, volúmenes persistentes, configuración de base de datos e imágenes. Verificar docker compose config y confirmar con docker compose ps los nombres nuevos; no borrar contenedores ni volúmenes anteriores.

## 4. Contrato de entrada
- El proyecto se inicia desde su raíz con Docker Compose.
- `app`, `vite` y `db` mantienen sus nombres de servicio actuales.

## 5. Contrato de salida
- Los contenedores se llaman `saas.laravel-app`, `saas.laravel-vite` y `saas.laravel-db`.
- `docker compose up -d --build` puede crear la stack aunque existan contenedores antiguos con nombres `unidad3-*`.
- Puertos, volúmenes y datos persistentes siguen iguales.
- La app responde en `http://localhost:8000` después de instalar dependencias y aplicar migraciones.

## 6. Seguridad y resiliencia
- No borrar contenedores anteriores ni volúmenes.
- No renombrar ni recrear volúmenes de Postgres, vendor o node_modules.
- Comprobar el archivo Compose antes de arrancar y confirmar los tres nombres después.

## 7. Archivos afectados
- `docker-compose.yml`
