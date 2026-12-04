# Plan: Microservicio Accounting

Status: progress

## 1. Descripción y alcance
Poseer pagos registrados, plan de cuentas, asientos balanceados e inmutables, cierres y reportes tenant-scoped; consumir hechos financieros idempotentes; Ecuador requiere validación legal externa.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work Unit decomposition: ownership y contrato financiero; ledger persistente; cierres/reportes; perfil Ecuador validado.

## 2. Dependencias previas
- Depende de base-microservicios-kafka, eventos de pedido/pago de Ordering y perfil regional de Restaurant Profile. Tanda final; requisitos Ecuador deben validarse antes de reglas fiscales.

## 3. Specs numeradas
- **S1**: Microservicio Accounting — Poseer pagos registrados, plan de cuentas, asientos balanceados e inmutables, cierres y reportes tenant-scoped; consumir hechos financieros idempotentes; Ecuador requiere validación legal externa.

## 4. Contrato de entrada
Consume hechos de pago/orden/cierre con IDs inmutables; Owner configura cuentas, registra pago manual y solicita cierre dentro de zona horaria tenant.

## 5. Contrato de salida
Salida: ledger doble partida balanceado, auditable e inmutable, cuentas, pagos registrados, cierres y reportes diarios; PostgreSQL privada; asientos reversos para corrección; contrato de eventos verificado.

## 6. Seguridad y resiliencia
- Idempotencia por event_id/origen, no borrar asientos, balance débito/crédito, autorización segregada y ventana local derivada de timezone. No afirmar cumplimiento fiscal sin asesor/fuente oficial.

## 7. Archivos afectados
- src/services/accounting/**; contracts/events/**; docs/product/accounting-ecuador.md; docs/architecture/service-data-ownership.md.
