# Apply: Enforcement mTLS para Identity

## Cambios

- Nginx termina HTTPS con TLS 1.2/1.3 y verifica certificados clientes con una CA dedicada exclusivamente a workloads BFF autorizados. Rechaza solicitudes no confiables antes de pasarlas a PHP.
- `/up` devuelve únicamente HTTP 204 y acepta llamadas solo desde loopback del contenedor. `/api/v1/health` queda detrás de mTLS.
- Compose publica el puerto HTTPS, monta certificado de servidor, llave de servidor y CA exclusiva del BFF en modo solo lectura, y permite elegir una red externa para la prueba aislada.
- Se añadieron scripts para certificados locales desechables y para verificar cliente válido, cliente ausente, cliente no confiable, certificado expirado y probe local. README documenta secretos, cliente BFF y rotación de CA/certificados, incluyendo recarga/recreación de Nginx y BFF.
- OpenAPI aclara que la autenticación mTLS se aplica en el ingreso y que los headers reenviados no autentican workloads.

## Verificación

| Comando | Resultado |
|---|---|
| `sh -n src/services/identity/scripts/generate-dev-mtls-certs.sh src/services/identity/scripts/verify-mtls.sh` | Pass, exit 0 |
| `git diff --check` | Pass, exit 0 |
| `DB_PASSWORD="$(openssl rand -hex 24)" docker compose -p identity-mtls-config -f src/services/identity/compose.yml config --quiet` | Pass, exit 0 |
| `src/services/identity/scripts/verify-mtls.sh` | Pass, exit 0. Docker Compose construyó un stack temporal; workload válido obtuvo HTTP 200, sin certificado (incluso enviando un `X-Client-Cert` falsificado) HTTP 403, certificado no confiable fue rechazado con HTTP 400, certificado expirado fue rechazado, `/up` local devolvió HTTP 204. El trap eliminó stack, volumen, red y certificados temporales. |

Las primeras ejecuciones del smoke test revelaron dos ajustes: curl considera HTTP 400 un éxito de transporte, y OpenSSL no acepta `-days 0` para emitir un cert expirado. La prueba ahora valida explícitamente 400/403 y crea el certificado expirado con `openssl ca` y fechas pasadas; la ejecución completa pasó también tras cambiar la trust root a una CA exclusiva del BFF. El smoke no crea ni inspecciona certificados productivos.
