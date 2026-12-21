<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\User;
use App\Support\Jwt;
use App\Tenancy\TenantManager;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Autentica la API de pedidos con un JWT Bearer y fija el tenant del token.
 *
 * El token es la única fuente del tenant: un token de otro tenant no puede
 * cambiar de contexto enviando cabeceras adicionales.
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        $claims = $token === null ? null : Jwt::verify($token);

        if ($claims === null) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $userId = filter_var($claims['sub'] ?? null, FILTER_VALIDATE_INT);
        $tenantId = filter_var($claims['tenant_id'] ?? null, FILTER_VALIDATE_INT);

        if ($userId === false || $tenantId === false) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $user = User::query()->find($userId);
        $tenant = Tenant::query()->find($tenantId);

        if ($user === null || $tenant === null || $user->tenant_id !== $tenant->id) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $tenancy = app(TenantManager::class);
        $tenancy->setTenant($tenant);
        Auth::setUser($user);
        $request->setUserResolver(static fn () => $user);

        try {
            return $next($request);
        } finally {
            $tenancy->clear();
        }
    }
}
