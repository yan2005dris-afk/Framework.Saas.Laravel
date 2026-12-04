<?php

namespace App\Services;

use App\Models\IdentityRefreshToken;
use App\Models\IdentitySession;
use App\Models\Principal;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class RefreshTokenService
{
    public function createFor(Principal $principal): RefreshTokenGrant
    {
        if (! Str::isUuid((string) $principal->id) || ! Str::isUuid((string) $principal->tenant_id)) {
            throw new LogicException('Cannot create a session for an invalid principal.');
        }

        $ttl = (int) config('tokens.refresh_family_ttl_seconds', 2592000);
        if ($ttl < 1) {
            throw new LogicException('Identity refresh token lifetime must be positive.');
        }

        return DB::transaction(function () use ($principal, $ttl): RefreshTokenGrant {
            $expiresAt = now()->addSeconds($ttl);
            $session = IdentitySession::query()->create([
                'principal_id' => $principal->id,
                'tenant_id' => $principal->tenant_id,
                'expires_at' => $expiresAt,
            ]);
            $rawToken = $this->newToken();
            $session->refreshTokens()->create([
                'token_hash' => $this->hash($rawToken),
                'expires_at' => $expiresAt,
            ]);

            return new RefreshTokenGrant($rawToken, $ttl, $session);
        });
    }

    public function rotate(string $rawToken): RefreshTokenGrant
    {
        $tokenHash = $this->hashIfValid($rawToken);
        if ($tokenHash === null) {
            throw new InvalidRefreshToken();
        }

        $result = DB::transaction(function () use ($tokenHash): array {
            $sessionId = IdentityRefreshToken::query()->where('token_hash', $tokenHash)->value('session_id');
            if (! is_string($sessionId)) {
                return ['status' => 'invalid'];
            }

            $session = IdentitySession::query()->whereKey($sessionId)->lockForUpdate()->first();
            $token = IdentityRefreshToken::query()
                ->where('session_id', $sessionId)
                ->where('token_hash', $tokenHash)
                ->lockForUpdate()
                ->first();

            if ($session === null || $token === null) {
                return ['status' => 'invalid'];
            }

            if ($token->consumed_at !== null) {
                if ($session->revoked_at === null) {
                    $session->forceFill(['revoked_at' => now()])->save();
                }

                return ['status' => 'replay'];
            }

            $now = now();
            if ($session->revoked_at !== null || $session->expires_at->lessThanOrEqualTo($now)
                || $token->expires_at->lessThanOrEqualTo($now)) {
                return ['status' => 'invalid'];
            }

            $token->forceFill(['consumed_at' => $now])->save();
            $nextToken = $this->newToken();
            $session->refreshTokens()->create([
                'token_hash' => $this->hash($nextToken),
                'expires_at' => $session->expires_at,
            ]);
            $secondsRemaining = max(1, $session->expires_at->getTimestamp() - $now->getTimestamp());

            return [
                'status' => 'rotated',
                'grant' => new RefreshTokenGrant($nextToken, $secondsRemaining, $session),
            ];
        }, attempts: 3);

        if ($result['status'] === 'replay') {
            // Throw after commit so family revocation survives the error response.
            throw new InvalidRefreshToken();
        }
        if ($result['status'] !== 'rotated') {
            throw new InvalidRefreshToken();
        }

        return $result['grant'];
    }

    public function revoke(string $rawToken): void
    {
        $tokenHash = $this->hashIfValid($rawToken);
        if ($tokenHash === null) {
            return;
        }

        DB::transaction(function () use ($tokenHash): void {
            $sessionId = IdentityRefreshToken::query()->where('token_hash', $tokenHash)->value('session_id');
            if (! is_string($sessionId)) {
                return;
            }

            $session = IdentitySession::query()->whereKey($sessionId)->lockForUpdate()->first();
            if ($session !== null && $session->revoked_at === null) {
                $session->forceFill(['revoked_at' => now()])->save();
            }
        }, attempts: 3);
    }

    private function newToken(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    private function hash(string $rawToken): string
    {
        return hash('sha256', $rawToken);
    }

    private function hashIfValid(string $rawToken): ?string
    {
        return strlen($rawToken) === 43 && preg_match('/^[A-Za-z0-9_-]{43}$/D', $rawToken) === 1
            ? $this->hash($rawToken)
            : null;
    }
}
