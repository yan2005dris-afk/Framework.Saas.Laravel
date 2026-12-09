# PRD — Plataforma SaaS de pedidos y reservas para restaurantes

**Estado:** propuesta de producto para validación
**Versión:** 0.1
**Audiencia:** negocio, producto, diseño e ingeniería

## 1. Resumen

Una plataforma web multitenant para que restaurantes independientes publiquen su menú, reciban pedidos para recoger y solicitudes de reserva, y organicen el trabajo de caja y cocina desde un mismo sistema. Cada restaurante opera en su propio subdominio y solo accede a los datos de su organización.

La hipótesis comercial recomendada es cobrar una suscripción mensual por restaurante, con planes diferenciados por capacidad y funciones. No se fijan precios en este documento. Conviene validar disposición de pago, prueba gratuita y límites de cada plan con restaurantes antes de construir facturación o publicar una tarifa.

## 2. Problema

Los restaurantes pequeños suelen combinar llamadas, mensajes y herramientas separadas para registrar pedidos y reservas. Esto hace difícil mantener un menú actualizado, evitar errores al transcribir pedidos y saber qué debe atender caja o cocina. Herramientas con comisión por cada venta pueden resultar impredecibles para negocios con márgenes estrechos.

## 3. Visión y propuesta de valor

Permitir que un restaurante publique su operación digital en minutos, conserve el control de su relación con el cliente y pague un costo mensual previsible. La plataforma debe ser útil desde una sola sucursal y admitir crecimiento sin mezclar información entre organizaciones.

### Principios de producto

1. Configuración sencilla para restaurantes sin equipo técnico.
2. Precio de software previsible, no una comisión por pedido en la oferta inicial.
3. Aislamiento fuerte de datos y permisos por organización.
4. El servidor es la autoridad para precios, disponibilidad, estados e inventario.
5. Interfaz rápida y adaptable a móvil; el cliente de restaurante no necesita instalar una aplicación.

## 4. Clientes y usuarios

| Persona | Necesidad | Resultado esperado |
|---|---|---|
| Propietario/administrador (`owner`) | Configurar el local, menú, mesas y personal; entender el desempeño | Control de la operación y de los accesos |
| Cajero (`cashier`) | Recibir pedidos, revisar solicitudes y avanzar estados permitidos | Menos transcripción y un flujo visible |
| Cocina (`kitchen`) | Ver pedidos que requieren preparación y marcar preparación/listo | Prioridades claras sin administrar datos comerciales |
| Cliente del restaurante | Consultar menú, enviar un pedido o solicitar una mesa | Confirmación clara y experiencia móvil sencilla |
| Operador del SaaS | Crear soporte y gestionar planes cuando exista administración global | Operación del servicio sin acceso casual a datos de tenants |

El rol de operador global y las herramientas internas de soporte no forman parte del MVP descrito aquí.

## 5. Modelo de negocio propuesto

### Hipótesis principal: suscripción mensual por local

- Suscripción recurrente por organización o sucursal, con límites transparentes.
- Prueba gratuita de duración por validar; no se propone pedir tarjeta durante el alta inicial hasta probar el flujo de conversión.
- Planes con escalones por sucursales, usuarios y capacidades operativas, no por volumen de ventas.
- Complementos futuros para pagos en línea, integraciones y reportes avanzados.
- Sin comisión por pedido en el MVP.

| Plan conceptual | Cliente objetivo | Diferenciación a validar |
|---|---|---|
| Inicial | Restaurante pequeño con un local | Menú, pedidos, reservas y operación básica |
| Crecimiento | Local con varios empleados y más demanda | Más usuarios, controles operativos y reportes |
| Multi-local | Grupo con varias ubicaciones | Sucursales, administración central y reportes consolidados |

Los nombres, precios, duración de prueba, cuotas y reglas de sobreuso quedan **por definir**. Antes de implementarlos, validar con entrevistas y pilotos: disposición mensual de pago, costo de soporte, frecuencia de pedidos, número habitual de empleados/locales y sensibilidad a límites.

### Métricas comerciales

- Conversión de registro a primer menú publicado.
- Conversión de prueba a suscripción pagada, una vez que exista billing.
- Ingreso recurrente mensual (MRR), cancelación y expansión por cliente.
- Costo de adquisición y tiempo de recuperación, cuando haya canales medibles.
- Uso semanal por restaurante y retención por cohorte.

## 6. Alcance del MVP

### Incluido

- Registro de organización y primer propietario.
- Subdominio por tenant y aislamiento de consultas y acciones.
- Gestión de menú/productos activos, precios y stock.
- Catálogo público por restaurante y checkout sin cuenta del cliente.
- Datos del comprador guardados como `Customer` asociado a pedidos; sin directorio CRM independiente.
- Cálculo de importes en servidor y reserva transaccional del inventario.
- Paneles internos de pedidos para caja y cocina con transiciones autorizadas.
- Gestión de mesas y solicitudes públicas de reserva por fecha, hora y comensales.
- Confirmación, cancelación y cierre de reservas por personal autorizado.
- Interfaz web adaptable, usando Blade/Livewire/Alpine y activos con Vite.

### Fuera del MVP

- Procesamiento de pagos, reembolsos, propinas o almacenamiento de tarjetas.
- Aplicación móvil nativa.
- Marketplace o descubrimiento de restaurantes entre tenants.
- Facturación, cobros recurrentes y enforcement de suscripciones dentro de la aplicación.
- Integraciones con POS, delivery, contabilidad, WhatsApp u otros proveedores.
- Inventario avanzado, compras a proveedores y múltiples almacenes.
- Promociones complejas, puntos, cupones y programa de fidelidad.
- Analítica predictiva o recomendaciones generadas por IA.

## 7. Recorridos principales

### Alta del restaurante

1. El propietario registra nombre de organización, datos de usuario y contraseña.
2. El sistema reserva un slug disponible y crea tenant y propietario.
3. El propietario accede al subdominio y configura menú, horarios, mesas y personal.
4. El sistema indica qué falta antes de publicar el menú.

### Pedido para recoger

1. El cliente abre el subdominio público y consulta productos activos.
2. Envía productos, cantidades y sus datos como comprador; no envía un total autoritativo.
3. El servidor valida tenant, precio y stock, guarda el pedido y reserva inventario en una transacción.
4. Caja y cocina procesan el pedido según su rol y el restaurante informa al cliente del estado disponible.

### Reserva

1. El cliente consulta disponibilidad con fecha, hora, duración y tamaño del grupo.
2. El servidor selecciona una mesa adecuada y crea una solicitud pendiente.
3. Caja/propietario confirma o cancela la solicitud.

## 8. Criterios de éxito del MVP

Los umbrales se fijarán con pilotos; se propone medir:

- Un nuevo restaurante puede publicar su primer menú sin asistencia técnica.
- Ninguna prueba de aislamiento permite leer o alterar registros de otro tenant.
- Un pedido válido guarda precios calculados por servidor y no deja stock negativo bajo solicitudes concurrentes.
- Una mesa no obtiene dos reservas activas con intervalos superpuestos bajo concurrencia.
- Caja y cocina solo ven y ejecutan acciones permitidas para su rol.
- Los usuarios pueden completar recorridos principales desde una pantalla móvil.
- Entrevistas/pilotos confirman que la suscripción mensual es entendible y aceptable frente a una comisión por venta.

## 9. Riesgos y supuestos

- **Disposición a pagar desconocida:** entrevistar y probar una oferta pagada antes de fijar tarifas.
- **Horarios distintos por restaurante:** definir zona horaria, turnos y días de cierre antes de cerrar el modelo de horarios.
- **Pedidos sin pago en línea:** el estado y la política de cancelación deben comunicarse claramente.
- **Abuso de formularios públicos:** throttling, validación, límites de datos y monitoreo.
- **Datos de clientes:** definir retención, exportación, borrado y aviso de privacidad antes del lanzamiento público.
- **Multi-sucursal:** aún no se decide si cada sucursal será un tenant independiente o una entidad hija de la organización.

## 10. Decisiones pendientes

1. País inicial, moneda, impuestos y requisitos de privacidad.
2. Duración de la prueba y forma de cobro.
3. Tarifas y cuotas de cada plan.
4. Modelo de organización multi-sucursal.
5. Política para pedidos: recogida, entrega propia o ambas; horarios y tiempos prometidos.
6. Confirmación automática o manual de pedidos y reservas.
7. Notificaciones por correo/SMS/WhatsApp y costo aceptable.
8. Retención y exportación de datos de clientes.
