# Plan: Enforcement mTLS para Identity

Status: review

## 1. Descripción y alcance
Aplicar autenticación mutua TLS en el ingreso de Identity para que solo workloads BFF autorizados puedan invocar endpoints internos de autenticación. Mantener el health check sin datos sensibles operativo para probes del contenedor y no confiar en headers de identidad reenviados.

Tamaño estimado: S (~10-50 líneas).
Estrategia de entrega: PR independiente desde develop, anterior a identity-auth-endpoints; completar certs locales de prueba, enforcement Nginx/Compose y guía de emisión/rotación sin incluir certificados privados ni autoridad productiva en el repositorio.

## 2. Dependencias previas
- Contrato src/contracts/http/identity-v1.yaml: BffWorkload mutualTLS para endpoints internos.
- Servicio Identity existente en src/services/identity; Compose publica el listener HTTP sin autenticación de workload.
- Plan pdd/progress/identity-auth-endpoints.md depende de esta barrera antes de aceptar tenant_id y emitir tokens.

## 3. Specs numeradas
- **S1**: TLS mutuo en API privada — El listener de Identity presenta certificado servidor TLS y requiere certificado cliente válido para las rutas API internas autenticadas; valida cadena contra una CA dedicada a los BFF autorizados, rechaza conexión sin cert, inválida, expirada o no confiable, y no acepta headers reenviados como sustituto de mTLS.
- **S2**: Health probes de mínimo privilegio — Mantener `/up` sin certificado únicamente para probe local dentro del contenedor y devolver solo HTTP 204; `/api/v1/health` sigue protegido por mTLS y no expone datos sensibles.
- **S3**: Configuración local y operación segura — Documentar generación de una CA efímera local para desarrollo/pruebas, certificados server/client, montaje de secretos de solo lectura, renovación/rotación y recarga/recreación de Nginx/BFF para tomar el trust material renovado. Ninguna llave privada o CA productiva queda en el repo o imagen.
- **S4**: Verificación observable — Agregar verificación reproducible de handshake: cliente válido accede a ruta protegida; cliente sin certificado y certificado no confiable/expirado son rechazados. Compose valida configuración y BFF tiene instrucciones de conexión para usar cert y CA.

## 4. Contrato de entrada
El workload BFF presenta un certificado cliente durante el handshake TLS; Identity valida vigencia, cadena de confianza y propósito de uso contra una CA confiable montada/configurada fuera de la imagen. Los endpoints internos siguen derivando tenant del contexto enviado por el BFF solo después de autenticar su workload.

## 5. Contrato de salida
Solo un BFF con certificado cliente válido puede llegar a rutas internas protegidas por el contrato OpenAPI. Solicitudes sin certificado o con certificado no confiable se rechazan en Nginx antes de reenviarse a PHP; `/up` entrega solo HTTP 204 por loopback. Documentación especifica paths de secret/config y comportamiento de rotación.

## 6. Seguridad y resiliencia
TLS 1.2+ (preferir 1.3 cuando el runtime lo soporte); certificados de cliente con uso extendido clientAuth, vigencia limitada y CA dedicada exclusivamente a los BFF autorizados; llaves privadas read-only desde secret mount, nunca en git ni baked image. Evitar TLS termination no confiable y headers X-Client-Cert sin canal autenticado; logs sin secretos. No incluir CA privada de producción.
- Destructive Testing Plan:
  Pruebas con CA/certificados efímeros generados para el test y contenedores descartables; retirar solo recursos efímeros creados por la prueba. No tocar volúmenes persistentes, certificados locales del usuario ni contenedores de otros proyectos.

## 7. Archivos afectados
- `src/services/identity/compose.yml`
- `src/services/identity/Dockerfile.nginx`
- `src/services/identity/docker/nginx.conf`
- `src/services/identity/README.md`
- `src/services/identity/tests/**`
- `src/contracts/http/identity-v1.yaml`
- `pdd/tasks/identity-mtls-enforcement.md`
- `pdd/plan/identity-mtls-enforcement.md`
