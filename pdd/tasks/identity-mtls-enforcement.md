# Task: Enforcement mTLS para Identity

Slug: identity-mtls-enforcement
Status: active
Date: 2026-12-04

## Context

Aplicar autenticación mutua TLS en el ingreso de Identity para que solo workloads BFF autorizados puedan invocar endpoints internos de autenticación. Mantener el health check sin datos sensibles operativo para probes del contenedor y no confiar en headers de identidad reenviados.

## Specs

S1. TLS mutuo en API privada: El listener de Identity presenta certificado servidor TLS y requiere certificado cliente válido para las rutas API internas autenticadas; valida cadena contra una CA dedicada a los BFF autorizados, rechaza conexión sin cert, inválida, expirada o no confiable, y no acepta headers reenviados como sustituto de mTLS.
S2. Health probes de mínimo privilegio: Mantener `/up` sin certificado únicamente para probe local dentro del contenedor y devolver solo HTTP 204; `/api/v1/health` sigue protegido por mTLS y no expone datos sensibles.
S3. Configuración local y operación segura: Documentar generación de una CA efímera local para desarrollo/pruebas, certificados server/client, montaje de secretos de solo lectura, renovación/rotación y recarga/recreación de Nginx/BFF para tomar el trust material renovado. Ninguna llave privada o CA productiva queda en el repo o imagen.
S4. Verificación observable: Agregar verificación reproducible de handshake: cliente válido accede a ruta protegida; cliente sin certificado y certificado no confiable/expirado son rechazados. Compose valida configuración y BFF tiene instrucciones de conexión para usar cert y CA.

## Tasks

- [x] T1: Implementación del work item

## Log

- L1: Task scaffolded for slug "identity-mtls-enforcement": Enforcement mTLS para Identity.
- L2: Nginx exige certificado cliente válido para todas las rutas HTTP de aplicación y confía en una CA exclusiva del BFF; solo `/up` se permite por loopback y responde 204. Compose publica HTTPS, monta certificado servidor/CA del BFF como read-only y la guía explica generación local, secretos de despliegue, rotación y recarga/recreación.
- L3: Smoke test Docker pasó con workload confiable (200), sin certificado y con header falsificado (403), certificado no confiable (400), certificado expirado rechazado y probe loopback (204). Primer intento reveló que curl devuelve éxito de proceso para respuestas HTTP 400; se corrigió la prueba para inspeccionar y validar el status HTTP.
