# Plan: Corregir el tenant context del layout guest

Status: review

## 1. Descripción y alcance
Corregir el error de renderizado del catálogo público: `<x-guest-layout>` encapsula la vista del layout y no recibe la variable `$tenant` que el layout usa al renderizar la ruta `orders.public.catalog`. El controlador obtiene correctamente el tenant desde `TenantManager`, pero el componente de Blade lo pierde al cruzar el límite del componente.

Tamaño estimado: S (<100 líneas).
Estrategia de entrega: PR separado apilado sobre la rama del PR de contratos mientras los PRs anteriores de la reorganización sigan abiertos.

## 2. Dependencias previas
- Aprobación humana de este plan y transición Pandorx de `plan` a `progress` antes de editar código de producción.
- La reorganización debe estar disponible bajo `src/apps/restaurant-web/`; el PR de corrección debe basarse en el PR de reorganización cuando ambos aún no estén integrados.

## 3. Specs numeradas
- **S1**: El componente `GuestLayout` debe proporcionar a su vista el tenant resuelto del request mediante `TenantManager`, conservando el aislamiento actual por subdominio. En el dominio central el valor puede ser `null`; el layout debe seguir mostrando el contenido central sin asumir que existe un tenant.
- **S2**: Añadir o ajustar una prueba de regresión que renderice `/menu` en un subdominio tenant y compruebe respuesta 200 y nombre del tenant. Mantener las pruebas existentes para dominio central y checkout.

## 4. Contrato de entrada
En `src/apps/restaurant-web/app/View/Components/GuestLayout.php`, el componente entrega datos explícitos a `layouts.guest`; `TenantManager` se limpia y resuelve por request en `ResolveTenant`.

## 5. Contrato de salida
`GET {tenant}.localhost/menu` renderiza 200 con el nombre del restaurante en la navegación y en el catálogo. Las rutas centrales que usan el mismo layout no producen errores cuando el tenant es `null`. No se cambian rutas, permisos, middleware ni comportamiento de checkout.

## 6. Seguridad y resiliencia
- Riesgo: filtrar tenant entre requests por el singleton `TenantManager`. Mitigación: leer su valor por request dentro del render del componente; `ResolveTenant` limpia el manager antes de resolver cada request. No cachear ni compartir el tenant globalmente.
- Verificación: prueba de regresión dirigida a `OrderTest`, suite Laravel completa en Docker con SQLite en memoria, diff check y escaneo de los usos del layout/component.

## 7. Archivos afectados
- `src/apps/restaurant-web/app/View/Components/GuestLayout.php`
- `src/apps/restaurant-web/tests/Feature/OrderTest.php`
- `pdd/progress/fix-guest-layout-tenant-context.md`

## Apply evidence — T1

- Se inyectó `TenantManager` en `GuestLayout` y se pasó el tenant actual explícitamente a `layouts.guest`; el valor puede ser `null` en el dominio central.
- La prueba de `/menu` por subdominio ahora comprueba que el nombre del tenant también llega al layout.
- Prueba dirigida de catálogo: pasó; comprobó HTTP 200, nombre del tenant, producto visible y checkout con total de servidor.
- Suite Laravel completa en Docker con SQLite en memoria y APP_KEY temporal: pasó (sin fallos; 40 warnings, 184 assertions).
- `git diff --check`: passed.
