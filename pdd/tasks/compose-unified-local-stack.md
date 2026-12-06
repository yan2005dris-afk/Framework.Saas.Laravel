# Task: Orquestar el stack local de servicios implementados

Slug: compose-unified-local-stack
Status: active
Date: 2026-12-06

## Context

Definir un arranque local unificado desde la raíz del repositorio para Laravel, infraestructura y microservicios que ya tienen implementación. Mantener bases aisladas, red compartida y configuración de desarrollo segura. No crear servicios vacíos para dominios sin código.

## Specs

S1. Arranque completo por defecto: después del bootstrap local de una sola vez, `docker compose up --build -d` desde la raíz debe iniciar la app Laravel, Kafka y los microservicios ejecutables existentes.

S2. Servicios incluidos: Identity, Restaurant Profile, Catalog, Inventory y Ordering, cada uno con su PostgreSQL aislado. Kitchen, Delivery, Accounting y Notifications no se representarán como contenedores vacíos; quedan fuera hasta tener implementación ejecutable.

S3. Dependencias locales: un bootstrap previo al primer arranque debe crear credenciales aleatorias únicas por servicio, certificados mTLS de desarrollo para Identity y la red compartida, sin versionar secretos ni claves privadas.

S4. Persistencia y puertos: conservar los volúmenes de cada base y los puertos actuales; no borrar ni resetear datos al subir o bajar el stack.

S5. Verificación: validar la configuración completa, estado saludable, endpoints de health y que el arranque Laravel simple siga funcionando por separado.

## Tasks

- [ ] T1: Incluir desde el Compose raíz los servicios existentes con nombres, redes y dependencias sin colisiones; `dc up --build -d` debe arrancarlos todos.
- [ ] T2: Preparar bootstrap local seguro que cree env files privados, certificados mTLS y red compartida antes del primer `dc up`.
- [ ] T3: Documentar comandos de subida, migraciones, estado/logs y apagado que preserven volúmenes.
- [ ] T4: Validar config, healthchecks y regresión del Compose Laravel básico.

## Log

- L1: Task scaffolded for slug "compose-unified-local-stack": Orquestar el stack local de servicios implementados.
