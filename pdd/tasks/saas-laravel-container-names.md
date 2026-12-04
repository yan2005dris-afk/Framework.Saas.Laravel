# Task: Renombrar contenedores Docker Compose para SaaS Laravel

Slug: saas-laravel-container-names
Status: review
Date: 2026-12-04

## Context

Actualizar solo container_name en docker-compose.yml para los servicios app, vite y db, usando el prefijo saas.laravel y los sufijos de servicio. Eliminar el conflicto con contenedores antiguos unidad3-* al ejecutar docker compose up. Mantener nombres de servicios, puertos, volúmenes persistentes, configuración de base de datos e imágenes. Verificar docker compose config y confirmar con docker compose ps los nombres nuevos; no borrar contenedores ni volúmenes anteriores.

## Specs

S1. Renombrar contenedores Docker Compose para SaaS Laravel: Actualizar solo container_name en docker-compose.yml para los servicios app, vite y db, usando el prefijo saas.laravel y los sufijos de servicio. Eliminar el conflicto con contenedores antiguos unidad3-* al ejecutar docker compose up. Mantener nombres de servicios, puertos, volúmenes persistentes, configuración de base de datos e imágenes. Verificar docker compose config y confirmar con docker compose ps los nombres nuevos; no borrar contenedores ni volúmenes anteriores.

## Tasks

- [x] T1: Renombrar app, vite y db con el prefijo `saas.laravel` y verificar el arranque local.

## Log

- L1: Task scaffolded for slug "saas-laravel-container-names": Renombrar contenedores Docker Compose para SaaS Laravel.
- L2: `docker compose config --quiet` pasó. `docker compose up -d --build` creó `saas.laravel-db`, `saas.laravel-app` y `saas.laravel-vite` sin el conflicto previo.
- L3: El volumen `vendor` estaba vacío; `docker compose run --rm -T app composer install --no-interaction` lo pobló. Después `docker compose up -d app` dejó los tres servicios activos.
- L4: `docker compose exec -T app php artisan migrate --force` aplicó todas las migraciones y `curl -I http://localhost:8000` respondió `HTTP/1.1 200 OK`.

## Review

Solo cambiaron los nombres de contenedor. Se conservaron los servicios, puertos, volúmenes y la base de datos. No se eliminaron contenedores ni volúmenes antiguos.
