<?php

namespace Tests\Feature;

use App\Models\IdentityRefreshToken;
use App\Models\IdentitySession;
use App\Models\Principal;
use App\Services\InvalidRefreshToken;
use App\Services\RefreshTokenService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

class RefreshTokenServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['tokens.refresh_family_ttl_seconds' => 3600]);
        Carbon::setTestNow('2026-12-04 12:00:00 UTC');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_it_persists_only_hashes_and_rotates_until_the_absolute_family_expiry(): void
    {
        $service = new RefreshTokenService();
        $principal = $this->principal();
        $first = $service->createFor($principal);

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{43}$/', $first->token);
        $firstHash = hash('sha256', $first->token);
        $this->assertDatabaseHas('identity_refresh_tokens', ['token_hash' => $firstHash, 'consumed_at' => null]);
        $this->assertDatabaseMissing('identity_refresh_tokens', ['token_hash' => $first->token]);

        Carbon::setTestNow(now()->addMinutes(10));
        $second = $service->rotate($first->token);

        $this->assertSame($first->session->id, $second->session->id);
        $this->assertSame(3000, $second->expiresIn);
        $this->assertSame($first->session->expires_at->getTimestamp(), $second->session->fresh()->expires_at->getTimestamp());
        $this->assertNotNull(IdentityRefreshToken::query()->where('token_hash', $firstHash)->firstOrFail()->consumed_at);
        $this->assertDatabaseHas('identity_refresh_tokens', ['token_hash' => hash('sha256', $second->token), 'consumed_at' => null]);
        $this->assertSame(2, IdentityRefreshToken::query()->where('session_id', $first->session->id)->count());

        Carbon::setTestNow($second->session->expires_at->subSecond());
        $lastSecond = $service->rotate($second->token);
        $this->assertSame(1, $lastSecond->expiresIn);
    }

    public function test_reusing_a_consumed_token_revokes_the_whole_family(): void
    {
        $service = new RefreshTokenService();
        $first = $service->createFor($this->principal());
        $second = $service->rotate($first->token);

        try {
            $service->rotate($first->token);
            $this->fail('A consumed refresh token must be rejected.');
        } catch (InvalidRefreshToken) {
            $this->assertNotNull($first->session->fresh()->revoked_at);
        }

        $this->expectException(InvalidRefreshToken::class);
        $service->rotate($second->token);
    }

    public function test_logout_is_idempotent_and_unknown_tokens_are_no_op(): void
    {
        $service = new RefreshTokenService();
        $grant = $service->createFor($this->principal());

        $service->revoke('not-a-valid-token');
        $this->assertNull($grant->session->fresh()->revoked_at);
        $service->revoke($grant->token);
        $service->revoke($grant->token);
        $this->assertNotNull($grant->session->fresh()->revoked_at);

        $this->expectException(InvalidRefreshToken::class);
        $service->rotate($grant->token);
    }

    public function test_tenant_scope_is_enforced_by_the_session_foreign_key(): void
    {
        $principal = $this->principal();

        $this->expectException(QueryException::class);
        IdentitySession::query()->create([
            'principal_id' => $principal->id,
            'tenant_id' => (string) Str::uuid(),
            'expires_at' => now()->addDay(),
        ]);
    }

    private function principal(): Principal
    {
        return Principal::query()->create([
            'tenant_id' => (string) Str::uuid(),
            'actor_type' => 'customer',
            'email' => Str::uuid().'@example.test',
            'credential_hash' => password_hash('not-used', PASSWORD_DEFAULT),
        ]);
    }
}
