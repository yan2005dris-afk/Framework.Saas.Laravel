# Plan: Microservicio Kitchen KDS

Status: progress

## 1. Descripción y alcance
Consumir eventos aceptados de Ordering y mantener proyección reconstruible para tablero TV, auditando acciones y solicitando transiciones autorizadas al owner Ordering.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de base-microservicios-kafka y de eventos/versiones publicados por Ordering. Tanda final tras Ordering.

## 3. Specs numeradas
- **S1**: Microservicio Kitchen KDS — Consumir eventos aceptados de Ordering y mantener proyección reconstruible para tablero TV, auditando acciones y solicitando transiciones autorizadas al owner Ordering.

## 4. Contrato de entrada
Consume OrderAccepted/OrderStatusChanged; staff autorizado solicita transición al API dueño Ordering, con ticket y versión esperada.

## 5. Contrato de salida
Salida: tablero KDS TV con proyección local reconstruible, filtros/antigüedad/canal/mesa/delivery, estado de proyección y auditoría; no es owner de lifecycle.

## 6. Seguridad y resiliencia
- Consumidor idempotente, orden por agregado, reintento/DLQ; comandos por rol/tenant y control de concurrencia; no cerrar orden mediante escritura local.

## 7. Archivos afectados
- src/services/kitchen/**; apps/restaurant-web KDS; contracts/events/**; contracts/pacts/**.
