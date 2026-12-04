# Plan: Base de microservicios, Kafka y contratos

Status: progress

## 1. Descripción y alcance
Establecer runtime compartido mínimo de plataforma, contratos HTTP/eventos versionados, outbox/inbox, Kafka local, Pact Broker, gates de compatibilidad y plantilla de deploy independiente. No implementar lógica de dominio de servicios.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de pedidos-restaurante-qr aprobado. Bloquea el inicio de servicios independientes hasta acordar contratos, runtime y pruebas de compatibilidad.

## 3. Specs numeradas
- **S1**: Base de microservicios, Kafka y contratos — Establecer runtime compartido mínimo de plataforma, contratos HTTP/eventos versionados, outbox/inbox, Kafka local, Pact Broker, gates de compatibilidad y plantilla de deploy independiente. No implementar lógica de dominio de servicios.

## 4. Contrato de entrada
Entradas: decisiones del plan padre, dominios/eventos y APIs iniciales, entorno Docker actual. Acordar envelope Kafka, naming/versionado, OpenAPI, topología local, outbox/inbox y Pact.

## 5. Contrato de salida
Salida: documentación de arquitectura y ownership; contratos iniciales versionados; broker Kafka local; template ejecutable Laravel/PHP con health check; Pact HTTP/message y Broker en CI con can-i-deploy; cliente Kafka decidido con spike reproducible. Sin lógica de negocio.

## 6. Seguridad y resiliencia
- Kafka sin PII innecesaria, ACL/TLS por ambiente, secretos fuera de git. Reintentos acotados, DLQ y replay auditado; las pruebas de contrato no sustituyen integración con Kafka.

## 7. Archivos afectados
- docs/architecture/**; contracts/**; infra/kafka/**; docker-compose.yml; CI y scaffolding de servicios.
