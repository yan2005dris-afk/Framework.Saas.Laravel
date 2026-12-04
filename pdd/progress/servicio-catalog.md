# Plan: Microservicio Catalog

Status: progress

## 1. Descripción y alcance
Poseer categorías, productos, modificadores, precios y disponibilidad publicada; exponer menú público y emitir cambios versionados, con base PostgreSQL privada.

Tamaño estimado: M (~100-400 líneas).
Estrategia de entrega: Work item derivado de pedidos-restaurante-qr; contratos independientes, base privada y ejecución paralela según dependencias del plan padre.

## 2. Dependencias previas
- Depende de base-microservicios-kafka y de identidad/permisos staff. Tanda 1 en paralelo con Restaurant Profile e Inventory.

## 3. Specs numeradas
- **S1**: Microservicio Catalog — Poseer categorías, productos, modificadores, precios y disponibilidad publicada; exponer menú público y emitir cambios versionados, con base PostgreSQL privada.

## 4. Contrato de entrada
Lectura pública del menú por tenant/sucursal; comandos staff autorizados para categorías, productos, modificadores, precio y disponibilidad.

## 5. Contrato de salida
Salida: catálogo publicado con precios/moneda y disponibilidad; API pública/admin con Pact; eventos versionados de catálogo; PostgreSQL privada. No reserva ni descuenta stock.

## 6. Seguridad y resiliencia
- Tenant/rol validados en servidor; precio y disponibilidad no se aceptan del browser como autoridad; eventos sin PII.

## 7. Archivos afectados
- src/services/catalog/**; src/contracts/http/**; contracts/events/**; contratos Pact.
