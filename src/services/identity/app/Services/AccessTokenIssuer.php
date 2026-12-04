<?php

namespace App\Services;

use App\Models\Principal;
use Firebase\JWT\JWT;
use Illuminate\Support\Str;
use LogicException;

class AccessTokenIssuer
{
    public function __construct(private readonly JwtSigningKeyProvider $keys) {}

    public function issue(Principal $principal): AccessTokenGrant
    {
        if (! $principal->exists || ! Str::isUuid((string) $principal->getKey())) {
            throw new LogicException('Cannot issue a token for an unpersisted principal.');
        }

        $principal = Principal::query()
            ->whereKey($principal->getKey())
            ->where('tenant_id', $principal->tenant_id)
            ->where('actor_type', $principal->actor_type)
            ->first() ?? throw new LogicException('Cannot issue a token for a stale principal context.');

        $scopes = $principal->scopes()->orderBy('scope')->pluck('scope')->all();
        $allowedScopes = match ($principal->actor_type) {
            'staff' => Principal::STAFF_SCOPES,
            'customer' => ['customer'],
            default => [],
        };

        if (! Str::isUuid((string) $principal->id)
            || ! Str::isUuid((string) $principal->tenant_id)
            || $allowedScopes === []
            || $scopes === []
            || array_diff($scopes, $allowedScopes) !== []) {
            throw new LogicException('Cannot issue a token for an invalid principal context.');
        }

        $issuer = config('tokens.issuer');
        $audience = config('tokens.audience');
        $ttl = (int) config('tokens.access_ttl_seconds', 300);
        if (! is_string($issuer) || filter_var($issuer, FILTER_VALIDATE_URL) === false
            || $audience !== 'restaurant-services' || $ttl < 1) {
            throw new LogicException('Identity JWT issuer configuration is invalid.');
        }

        $key = $this->keys->activeSigningKey();
        $issuedAt = time();
        $payload = [
            'iss' => $issuer,
            'sub' => (string) $principal->id,
            'aud' => $audience,
            'iat' => $issuedAt,
            'exp' => $issuedAt + $ttl,
            'jti' => (string) Str::uuid(),
            'tenant_id' => (string) $principal->tenant_id,
            'actor_type' => $principal->actor_type,
            'scopes' => array_values($scopes),
        ];

        return new AccessTokenGrant(
            JWT::encode($payload, $key['private_key'], 'RS256', $key['kid']),
            $ttl,
        );
    }
}
