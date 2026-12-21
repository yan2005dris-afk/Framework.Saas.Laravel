<?php

namespace Tests\Unit;

use App\Support\Jwt;
use Tests\TestCase;

class JwtTest extends TestCase
{
    public function test_issued_token_round_trips_its_claims(): void
    {
        $token = Jwt::issue(['sub' => 7, 'tenant_id' => 3, 'role' => 'owner']);
        $claims = Jwt::verify($token);

        $this->assertNotNull($claims);
        $this->assertSame(7, $claims['sub']);
        $this->assertSame(3, $claims['tenant_id']);
        $this->assertSame('owner', $claims['role']);
        $this->assertArrayHasKey('exp', $claims);
        $this->assertArrayHasKey('jti', $claims);
    }

    public function test_tampered_and_malformed_tokens_are_rejected(): void
    {
        $token = Jwt::issue(['sub' => 7, 'tenant_id' => 3]);
        [$header, $payload, $signature] = explode('.', $token);
        $forged = rtrim(strtr(base64_encode(json_encode([
            'sub' => 7, 'tenant_id' => 99, 'exp' => time() + 60,
        ])), '+/', '-_'), '=');

        $this->assertNull(Jwt::verify($header.'.'.$forged.'.'.$signature));
        $this->assertNull(Jwt::verify($header.'.'.$payload));
        $this->assertNull(Jwt::verify(''));
    }

    public function test_expired_token_is_rejected(): void
    {
        config(['api.token_ttl_minutes' => -1]);
        $token = Jwt::issue(['sub' => 1, 'tenant_id' => 1]);

        $this->assertNull(Jwt::verify($token));
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalidKeys')]
    public function test_invalid_keys_cannot_sign_tokens(string $key): void
    {
        config(['app.key' => $key]);
        $this->expectException(\RuntimeException::class);
        Jwt::issue(['sub' => 7, 'tenant_id' => 3]);
    }

    public static function invalidKeys(): array
    {
        return [['short'], ['base64:%%%'], ['base64:YQ==']];
    }
}
