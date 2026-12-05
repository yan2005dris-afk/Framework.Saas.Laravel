<?php

namespace App\Http\Middleware;

use Closure;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class IdentityAccessToken
{
    public function handle(Request $request, Closure $next, string ...$requiredScopes): Response
    {
        try {
            $claims = $this->claims($request->bearerToken());
        } catch (Throwable) {
            return response()->json(['type' => 'about:blank', 'title' => 'Unauthorized', 'status' => 401], 401);
        }

        foreach ($requiredScopes as $scope) {
            if (! in_array($scope, $claims->scopes, true)) {
                return response()->json(['type' => 'about:blank', 'title' => 'Forbidden', 'status' => 403], 403);
            }
        }

        $request->attributes->set('identity_claims', $claims);

        return $next($request);
    }

    private function claims(?string $token): object
    {
        if (! is_string($token) || substr_count($token, '.') !== 2) {
            throw new \UnexpectedValueException('Missing bearer token.');
        }

        [$encodedHeader] = explode('.', $token, 2);
        $header = JWT::jsonDecode(JWT::urlsafeB64Decode($encodedHeader));
        $kid = is_object($header) ? ($header->kid ?? null) : null;
        if (! is_object($header) || ($header->alg ?? null) !== 'RS256' || ! is_string($kid)) {
            throw new \UnexpectedValueException('Unsupported signing key.');
        }

        $keyPaths = config('identity.public_key_paths', []);
        $keyPath = is_array($keyPaths) ? ($keyPaths[$kid] ?? null) : null;
        $key = is_string($keyPath) ? @file_get_contents($keyPath) : false;
        if (! is_string($key) || $key === '') {
            throw new \UnexpectedValueException('Signing key is unavailable.');
        }

        JWT::$leeway = (int) config('identity.clock_skew_seconds', 30);
        $claims = JWT::decode($token, new Key($key, 'RS256'));
        $now = time();
        $issuer = config('identity.issuer');

        if (! is_string($issuer) || $issuer === ''
            || ($claims->iss ?? null) !== $issuer
            || ($claims->aud ?? null) !== config('identity.audience')
            || ! is_int($claims->iat ?? null)
            || $claims->iat > $now + JWT::$leeway
            || ! is_int($claims->exp ?? null)
            || $claims->exp <= $claims->iat
            || ! is_string($claims->sub ?? null)
            || ! Str::isUuid($claims->sub)
            || ! is_string($claims->tenant_id ?? null)
            || ! Str::isUuid($claims->tenant_id)
            || ! is_string($claims->jti ?? null)
            || ! Str::isUuid($claims->jti)
            || ! in_array($claims->actor_type ?? null, ['staff', 'customer'], true)
            || ! is_array($claims->scopes ?? null)
            || $claims->scopes === []) {
            throw new \UnexpectedValueException('Invalid access token claims.');
        }

        $allowedScopes = $claims->actor_type === 'staff'
            ? ['owner', 'cashier', 'kitchen']
            : ['customer'];
        if (array_filter($claims->scopes, fn ($scope) => ! is_string($scope)) !== []
            || array_diff($claims->scopes, $allowedScopes) !== []
            || count(array_unique($claims->scopes)) !== count($claims->scopes)) {
            throw new \UnexpectedValueException('Invalid access token scopes.');
        }

        return $claims;
    }
}
