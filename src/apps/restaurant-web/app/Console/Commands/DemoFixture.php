<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Jwt;
use App\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Crea datos mínimos y un JWT para la verificación E2E local del stack.
 *
 * Solo para desarrollo: no se ejecuta al arrancar y no debe usarse en
 * producción. Imprime una línea JSON con tenant, usuario, producto y token.
 */
class DemoFixture extends Command
{
    protected $signature = 'app:demo-fixture {--tenant=acme} {--email=ana@acme.test}';

    protected $description = 'Crea tenant/usuario/producto demo y emite un JWT para probar la API';

    public function handle(): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('app:demo-fixture solo se ejecuta en local o testing.');

            return self::FAILURE;
        }

        $slug = (string) $this->option('tenant');
        $tenant = Tenant::query()->firstOrCreate(['slug' => $slug], ['name' => ucfirst($slug)]);
        $user = User::query()->firstOrCreate(
            ['email' => (string) $this->option('email')],
            [
                'name' => 'Demo '.$slug,
                // Contraseña aleatoria: el flujo E2E usa el JWT, no el login.
                'password' => Hash::make(bin2hex(random_bytes(16))),
                'tenant_id' => $tenant->id,
                'role' => User::ROLE_OWNER,
            ],
        );

        if ($user->tenant_id !== $tenant->id) {
            $this->error('El usuario ya existe en otro tenant.');

            return self::FAILURE;
        }

        $tenancy = app(TenantManager::class);
        $tenancy->setTenant($tenant);

        try {
            $product = Product::query()->firstOrCreate(
                ['name' => 'U4 E2E Product'],
                ['price' => '10.00', 'stock' => 100, 'is_active' => true],
            );
        } finally {
            $tenancy->clear();
        }

        $this->line((string) json_encode([
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'user_id' => $user->id,
            'product_id' => $product->id,
            'token' => Jwt::issue([
                'sub' => $user->id,
                'tenant_id' => $tenant->id,
                'tenant_slug' => $tenant->slug,
                'role' => User::ROLE_OWNER,
            ]),
        ]));

        return self::SUCCESS;
    }
}
