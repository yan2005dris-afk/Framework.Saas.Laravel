# Plan: Microservicio Notifications

Status: progress

## 1. Descripción y alcance
Consumir eventos relevantes y gestionar preferencias, entregas/reintentos de notificaciones sin bloquear pedidos ni duplicar innecesariamente datos de dominio.

Tamaño estimado: S (~10-50 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de base-microservicios-kafka y del catálogo de eventos de Ordering/Accounting. Tanda final independiente de persistencia contable.

## 3. Specs numeradas
- **S1**: Microservicio Notifications — Consumir eventos relevantes y gestionar preferencias, entregas/reintentos de notificaciones sin bloquear pedidos ni duplicar innecesariamente datos de dominio.

## 4. Contrato de entrada
Consume eventos de estado de pedido/pago y preferencias del cliente o restaurante; no participa en autorización ni respuesta síncrona de checkout.

## 5. Contrato de salida
Salida: preferencias de canal, jobs/reintentos de entrega y estado mínimo; notification provider intercambiable; publicar métricas sin bloquear productores.

## 6. Seguridad y resiliencia
- Idempotencia por evento/destinatario/canal, reintentos limitados, DLQ, opt-out, PII mínima, secretos de proveedor aislados.

## 7. Archivos afectados
- src/services/notifications/**; contracts/events/**; docs/architecture/service-data-ownership.md.
