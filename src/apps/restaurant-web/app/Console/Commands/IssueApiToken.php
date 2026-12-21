<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Jwt;
use Illuminate\Console\Command;

/**
 * Emite un JWT local para probar la API de pedidos.
 *
 * Nunca se ejecuta al arrancar el stack: es una herramienta manual de
 * desarrollo. El token usa la APP_KEY del entorno y expira según JWT_TTL_MINUTES.
 */
class IssueApiToken extends Command
{
    protected $signature = 'app:issue-token
        {tenant : Slug del tenant}
        {email : Email de un usuario del tenant}
        {--role= : Rol incluido en el claim (por defecto el del usuario)}';

    protected $description = 'Emite un JWT de desarrollo para la API de pedidos';

    public function handle(): int
    {
        $tenant = Tenant::query()->where('slug', $this->argument('tenant'))->first();

        if ($tenant === null) {
            $this->error('Tenant no encontrado.');

            return self::FAILURE;
        }

        $user = User::query()
            ->where('tenant_id', $tenant->id)
            ->where('email', $this->argument('email'))
            ->first();

        if ($user === null) {
            $this->error('Usuario no encontrado en el tenant.');

            return self::FAILURE;
        }

        $this->line(Jwt::issue([
            'sub' => $user->id,
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'role' => $this->option('role') ?: ($user->role ?: User::ROLE_OWNER),
        ]));

        return self::SUCCESS;
    }
}
