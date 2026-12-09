# Pedidos en línea y reservas de mesas para el SaaS multitenant

Status: review

## 1. Descripción y alcance
Implementación de T1 / S1 únicamente: contrato de roles owner, cashier y kitchen con autorización dentro del tenant actual. El registro asigna owner al creador de la organización; solo owner aprovisiona cashier/kitchen y administra catálogo; owner y cashier operan pedidos; kitchen consulta pedidos y solo puede pasarlos a `preparing`. S2–S5 (checkout público, nuevos tableros/flujo de pedidos, reservas y límites de abuso público) quedan fuera.

Worktree `feat/operaciones-restaurante-multitenant`, separado del worktree principal y basado exactamente en `develop` (`f6514be808e169a089bc75407096c423ce998993`). El tamaño máximo requerido es 600 líneas.

## 2. Dependencias previas
- Ticket de alcance: `.pandorx/tickets/operaciones-restaurante-multitenant.md`, S1.
- Infraestructura existente: `TenantManager`, `ResolveTenant`, scope `BelongsToTenant`, Laravel 13 y flujo `OrderWorkflow`.
- La ruta PDD indicada no existía al comenzar; este documento se crea para guardar el plan de T1 y la evidencia.

## 3. Specs numeradas
- **S1**: roles y autorización tenant-scoped: owner registra/gestiona personal y catálogo, owner/cashier gestionan pedidos, kitchen consulta y actualiza preparación; denegar roles indebidos y datos de otros tenants.
- **Fuera de alcance**: S2, S3 (nuevos flujos/tableros), S4 y S5.

## 4. Contrato de entrada
- El usuario autenticado se valida contra el tenant resuelto por el host y su `tenant_id`.
- Aprovisionamiento acepta nombre, email único, rol cashier/kitchen y contraseña confirmada; ignora cualquier `tenant_id` enviado por el cliente.
- La actualización de estado se autoriza por rol y tenant antes de aplicar el `OrderWorkflow` existente.

## 5. Contrato de salida
- Usuarios poseen rol `owner`, `cashier` o `kitchen`; usuarios previos conservan acceso como owner por el default aditivo.
- El creador de una organización se guarda como owner. Los nuevos miembros se crean mediante la relación del tenant actual.
- Policies y guards limitan personal, catálogo y pedidos según S1; los links de navegación reflejan esos permisos.

## 6. Seguridad y resiliencia
- Policies fallan cerradas si no hay tenant y verifican `tenant_id`; el route model binding tenant-scoped impide resolver pedidos ajenos.
- Rol de personal restringido a cashier/kitchen; no se permite aprovisionar otro owner. Contraseña usa las reglas por defecto del registro.
- Migración aditiva con default owner. Pruebas ejecutadas únicamente con SQLite `:memory:`; no se ejecutó reset ni migración contra la BD local PostgreSQL.
- No se copió código de `/tmp/template/AnomaliPOS`; no se requieren avisos de licencia adicionales.

## 7. Archivos afectados
- `src/app/Models/User.php`, `src/database/migrations/2026_12_04_100003_add_role_to_users_table.php`, `src/database/factories/UserFactory.php`.
- `src/app/Policies/{UserPolicy,ProductPolicy,OrderPolicy}.php`, `src/app/Providers/AppServiceProvider.php`.
- `src/app/Http/Controllers/{Auth/RegisteredUserController,ProductController,OrderController,StaffController}.php`, `src/routes/web.php`.
- `src/resources/views/{layouts/navigation,staff/index}.blade.php`.
- `src/tests/Feature/{Auth/RegistrationTest,OrderTest,RoleAuthorizationTest}.php`.

## Evidencia de implementación
- Pruebas cubren asignación owner, aprovisionamiento y roles inválidos, control del `tenant_id`, catálogo, permisos de pedidos y cocina, tenant central sin contexto y route binding de un pedido extranjero.
- El owner conserva operación de pedidos como administrador del tenant; cashier opera pedidos; kitchen solo puede moverlos a `preparing`. `shipped` y cancelación quedan para owner/cashier.
- El diff total, incluido este documento, es de 504 líneas; queda bajo el máximo de 600.

## Informe de verificación
Cada entrada declara una sola máquina de estado. No hay URL/archivo de log persistido; las salidas fueron observadas en la sesión.

- **S1 — suite completo** | required: yes | command: `docker run --rm -v "$PWD:/var/www/html" -v frameworksaaslaravel_vendor:/var/www/html/vendor:ro -w /var/www/html -e DB_CONNECTION=sqlite -e DB_DATABASE=:memory: -e APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= framework-saas-test-app:latest php artisan test` (con `.env` temporal `APP_ENV=testing`, retirado luego) | exit: 0 | output: 39 tests passed, 141 assertions | link: no persistido | state: passed.
- **S1 — sintaxis PHP** | required: yes | command: `docker run --rm -v "$PWD:/var/www/html" -v frameworksaaslaravel_vendor:/var/www/html/vendor:ro -w /var/www/html framework-saas-test-app:latest sh -c 'php -l app/Models/User.php && php -l app/Http/Controllers/Auth/RegisteredUserController.php && php -l app/Http/Controllers/ProductController.php && php -l app/Http/Controllers/OrderController.php && php -l app/Http/Controllers/StaffController.php && php -l app/Policies/UserPolicy.php && php -l app/Policies/ProductPolicy.php && php -l app/Policies/OrderPolicy.php && php -l app/Providers/AppServiceProvider.php && php -l database/factories/UserFactory.php && php -l database/migrations/2026_12_04_100003_add_role_to_users_table.php && php -l routes/web.php && php -l tests/Feature/RoleAuthorizationTest.php && php -l tests/Feature/OrderTest.php'` | exit: 0 | output: 14 PHP files report no syntax errors | link: no persistido | state: passed.
- **S1 — compilación de assets** | required: yes | command: `docker run --rm -v "$PWD:/app" -v frameworksaaslaravel_node_modules:/app/node_modules -v frameworksaaslaravel_vendor:/app/vendor:ro -w /app node:22-alpine npm run build` | exit: 0 | output: Vite 8.3.8 built manifest, CSS and JS successfully (344 ms) | link: no persistido | state: passed.
- **S1 — whitespace** | required: yes | command: `git diff --check` | exit: 0 | output: sin errores | link: no persistido | state: passed.
- **S1 — worktree/base** | required: yes | command: `git merge-base --is-ancestor develop HEAD` | exit: 0 | output: develop y HEAD apuntan al commit base `f6514be808e169a089bc75407096c423ce998993`; el branch está en un worktree distinto | link: no persistido | state: passed.
- **S1 — límite 600 líneas** | required: yes | command: `read additions deletions < <(git diff --numstat | awk '{ added += $1; deleted += $2 } END { print added, deleted }'); new_lines=$(wc -l app/Policies/UserPolicy.php app/Policies/ProductPolicy.php app/Policies/OrderPolicy.php app/Http/Controllers/StaffController.php database/migrations/2026_12_04_100003_add_role_to_users_table.php resources/views/staff/index.blade.php tests/Feature/RoleAuthorizationTest.php ../pdd/progress/operaciones-restaurante-multitenant.md | awk 'END { print $1 }'); total=$((additions + deletions + new_lines)); printf 'tracked_additions=%s tracked_deletions=%s new_file_lines=%s total_diff_lines=%s limit=600\n' "$additions" "$deletions" "$new_lines" "$total"; test "$total" -le 600 && git diff --check && test ! -e .env && test ! -e public/build/manifest.json && printf '%s\n' 'size, tracked whitespace, and temporary-file cleanup: passed'` | exit: 0 | output: 94 tracked additions + 25 deletions + 385 new-file lines = 504 total, <=600 | link: no persistido | state: passed.
- **S1 — PostgreSQL local** | required: no | command/job: ninguno; omitido para proteger la BD local según la instrucción | result: migraciones cubiertas por tests SQLite en memoria | output: no aplica | link: no aplica | state: not_run.

## Revisión manual
- Resultado: aprobado para PR1; no encontré defectos bloqueantes en el aislamiento por tenant, el alta del owner, la provisión de personal ni los permisos de catálogo y pedidos.
- Comprobé las policies, los controladores, las rutas, el route model binding, los enlaces de navegación y las pruebas Feature correspondientes a S1.
- La asignación del rol se hace en el servidor; la provisión crea usuarios mediante la relación del tenant actual y limita el rol a cashier/kitchen. Las policies comprueban tenant actual y rol; los pedidos de otro tenant no se resuelven.
- Evidencia de implementación: suite SQLite en memoria con 39 pruebas y 141 assertions, lint PHP, build Vite y `git diff --check` reportados por el implementador.
- Limitación: el reviewer automatizado de Pandorx quedó invalidado al agotarse cuota del proveedor durante `security-resilience`; la revisión de este cambio la realicé manualmente a solicitud del usuario.
