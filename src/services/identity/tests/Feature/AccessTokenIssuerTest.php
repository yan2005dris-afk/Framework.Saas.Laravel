<?php

namespace Tests\Feature;

use App\Models\Principal;
use App\Services\AccessTokenIssuer;
use App\Services\JwtSigningKeyProvider;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class AccessTokenIssuerTest extends TestCase
{
    use RefreshDatabase;

    private string $keyDirectory;

    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        $this->assertTrue(openssl_pkey_export($key, $privatePem));
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);

        $this->keyDirectory = sys_get_temp_dir().'/identity-jwt-'.Str::random(12);
        mkdir($this->keyDirectory, 0700, true);
        $privatePath = $this->keyDirectory.'/private.pem';
        $publicPath = $this->keyDirectory.'/public.pem';
        file_put_contents($privatePath, $privatePem, LOCK_EX);
        file_put_contents($publicPath, $details['key'], LOCK_EX);
        $this->publicKey = $details['key'];

        config([
            'tokens.issuer' => 'https://identity.test',
            'tokens.audience' => 'restaurant-services',
            'tokens.active_kid' => 'test-key-1',
            'tokens.private_key_path' => $privatePath,
            'tokens.public_key_paths' => ['test-key-1' => $publicPath],
            'tokens.access_ttl_seconds' => 300,
        ]);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->keyDirectory.'/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->keyDirectory);
        parent::tearDown();
    }

    public function test_it_issues_rs256_access_token_with_required_claims_and_kid(): void
    {
        $principal = $this->principal('staff', ['owner', 'cashier']);

        $grant = (new AccessTokenIssuer(new JwtSigningKeyProvider()))->issue($principal);
        $headers = new \stdClass();
        $claims = JWT::decode($grant->token, new Key($this->publicKey, 'RS256'), $headers);

        $this->assertSame('test-key-1', $headers->kid);
        $this->assertSame(['test-key-1' => $this->publicKey], (new JwtSigningKeyProvider())->publicKeys());
        $this->assertSame('https://identity.test', $claims->iss);
        $this->assertSame('restaurant-services', $claims->aud);
        $this->assertSame($principal->id, $claims->sub);
        $this->assertSame($principal->tenant_id, $claims->tenant_id);
        $this->assertSame('staff', $claims->actor_type);
        $this->assertSame(['cashier', 'owner'], $claims->scopes);
        $this->assertSame(300, $claims->exp - $claims->iat);
        $this->assertTrue(Str::isUuid($claims->jti));
        $this->assertSame(300, $grant->expiresIn);
    }

    public function test_it_uses_only_scopes_assigned_to_the_principal(): void
    {
        $principal = $this->principal('staff', []);

        $this->expectException(LogicException::class);
        (new AccessTokenIssuer(new JwtSigningKeyProvider()))->issue($principal);
    }

    public function test_it_rejects_an_unpersisted_principal(): void
    {
        $principal = new Principal([
            'tenant_id' => (string) Str::uuid(),
            'actor_type' => 'customer',
            'email' => 'unpersisted@example.test',
            'credential_hash' => password_hash('not-used', PASSWORD_DEFAULT),
        ]);

        $this->expectException(LogicException::class);
        (new AccessTokenIssuer(new JwtSigningKeyProvider()))->issue($principal);
    }

    public function test_it_rejects_a_tenant_changed_on_an_existing_model_instance(): void
    {
        $principal = $this->principal('customer', ['customer']);
        $principal->tenant_id = (string) Str::uuid();

        $this->expectException(LogicException::class);
        (new AccessTokenIssuer(new JwtSigningKeyProvider()))->issue($principal);
    }

    public function test_it_fails_closed_when_the_active_signing_key_is_not_configured(): void
    {
        config(['tokens.active_kid' => 'missing-key']);

        $this->expectException(\RuntimeException::class);
        (new AccessTokenIssuer(new JwtSigningKeyProvider()))->issue($this->principal('customer', ['customer']));
    }

    public function test_it_rejects_invalid_issuer_audience_and_lifetime_configuration(): void
    {
        $issuer = new AccessTokenIssuer(new JwtSigningKeyProvider());
        $principal = $this->principal('customer', ['customer']);

        foreach ([
            ['tokens.issuer' => 'not-a-uri'],
            ['tokens.audience' => 'unapproved-audience'],
            ['tokens.access_ttl_seconds' => 0],
        ] as $invalidConfig) {
            config($invalidConfig);
            try {
                $issuer->issue($principal);
                $this->fail('Invalid issuer, audience, or lifetime configuration must be rejected.');
            } catch (LogicException) {
                $this->assertTrue(true);
            }
            config([
                'tokens.issuer' => 'https://identity.test',
                'tokens.audience' => 'restaurant-services',
                'tokens.access_ttl_seconds' => 300,
            ]);
        }
    }

    public function test_it_rejects_a_public_key_that_does_not_match_the_active_private_key(): void
    {
        $differentKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($differentKey);
        $differentDetails = openssl_pkey_get_details($differentKey);
        $this->assertIsArray($differentDetails);
        file_put_contents($this->keyDirectory.'/public.pem', $differentDetails['key'], LOCK_EX);

        $this->expectException(\RuntimeException::class);
        (new JwtSigningKeyProvider())->activeSigningKey();
    }

    private function principal(string $actorType, array $scopes): Principal
    {
        $principal = Principal::query()->create([
            'tenant_id' => (string) Str::uuid(),
            'actor_type' => $actorType,
            'email' => Str::uuid().'@example.test',
            'credential_hash' => password_hash('not-used', PASSWORD_DEFAULT),
        ]);
        if ($scopes !== []) {
            $principal->assignScopes($scopes);
        }

        return $principal;
    }
}
