# Plan: Microservicio Delivery

Status: progress

## 1. Descripción y alcance
Poseer workflow de despacho y datos mínimos de entrega; consumir órdenes delivery y publicar eventos de asignación/despacho/completado sin marketplace ni tracking externo.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de base-microservicios-kafka, Profile y eventos delivery de Ordering. Tanda final.

## 3. Specs numeradas
- **S1**: Microservicio Delivery — Poseer workflow de despacho y datos mínimos de entrega; consumir órdenes delivery y publicar eventos de asignación/despacho/completado sin marketplace ni tracking externo.

## 4. Contrato de entrada
Consume OrderAccepted para fulfillment delivery; API staff para asignar/despachar/completar; envía cambios por eventos al owner Ordering cuando afecten lifecycle global.

## 5. Contrato de salida
Salida: workflow de despacho y dirección mínima cifrada/restringida; estados asignado/en ruta/despachado/completado; eventos versionados y PostgreSQL privada. Sin marketplace ni tracking externo.

## 6. Seguridad y resiliencia
- Limitar acceso/retención de dirección, auditar actor, comandos idempotentes, ACL de topics y minimización de PII.

## 7. Archivos afectados
- src/services/delivery/**; contracts/events/**; contracts/pacts/**.
