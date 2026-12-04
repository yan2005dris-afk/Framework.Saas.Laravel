# Documentación del producto

Estos documentos describen el producto SaaS para restaurantes sobre el repositorio Laravel existente. Los aspectos comerciales que aún no se han validado se identifican como hipótesis; los límites y precios finales requieren datos de mercado y decisión del negocio.

## Documentos

- [PRD — visión y alcance del producto](PRD.md)
- [SRS — requisitos del sistema](SRS.md)
- [Contratos Laravel entre interfaz y backend](../architecture/laravel-contracts.md)

## Estado de referencia

La aplicación usa Laravel, Blade, Livewire, Alpine, Vite y PostgreSQL. El tenant se resuelve por subdominio y los roles de restaurante son `owner`, `cashier` y `kitchen`. El flujo base de pedidos existente precede al alcance de pedidos públicos y reservas. Los documentos describen el producto objetivo y señalan las capacidades que dependen de los PR de pedidos y reservas; no implican que una función pendiente ya esté desplegada.

Para decisiones operativas del entorno local, consultar [la guía de multitenancy](../local-multitenancy.md). Para el avance técnico de cada entrega, consultar los artefactos PDD de `pdd/`.
