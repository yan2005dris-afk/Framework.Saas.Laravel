<?php

namespace Tests\Feature;

use App\Models\Principal;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AuthenticationEndpointsTest extends TestCase
{
    use RefreshDatabase;

    private string $keyDirectory;
    private string $publicKey;

    protected function setUp(): void
    {
        parent::setUp();
        config(['cache.default' => 'array']);

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $this->assertNotFalse($key);
        $this->assertTrue(openssl_pkey_export($key, $privatePem));
        $details = openssl_pkey_get_details($key);
        $this->assertIsArray($details);
        $this->keyDirectory = sys_get_temp_dir().'/identity-auth-'.Str::random(12);
        mkdir($this->keyDirectory, 0700, true);
        $privatePath = $this->keyDirectory.'/private.pem';
        $publicPath = $this->keyDirectory.'/public.pem';
        file_put_contents($privatePath, $privatePem, LOCK_EX);
        file_put_contents($publicPath, $details['key'], LOCK_EX);
        $this->publicKey = $details['key'];

        config([
            'tokens.issuer' => 'https://identity.test',
            'tokens.audience' => 'restaurant-services',
            'tokens.active_kid' => 'auth-test-key',
            'tokens.private_key_path' => $privatePath,
            'tokens.public_key_paths' => ['auth-test-key' => $publicPath],
            'tokens.access_ttl_seconds' => 300,
            'tokens.refresh_family_ttl_seconds' => 3600,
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

    public function test_customer_registration_is_generic_and_stores_tenant_scoped_argon2id_credential(): void
    {
        $payload = $this->registration();
        $first = $this->postJson('/api/v1/auth/customers/register', $payload);
        $second = $this->postJson('/api/v1/auth/customers/register', $payload);

        $first->assertAccepted()->assertExactJson(['message' => 'If the address is eligible, registration has been accepted.']);
        $second->assertAccepted()->assertExactJson($first->json());
        $this->assertSame(1, Principal::query()->where('actor_type', 'customer')->count());
        $this->postJson('/api/v1/auth/customers/register', [...$payload, 'actor_type' => 'staff', 'scopes' => ['owner']])->assertBadRequest();

        $principal = Principal::query()->firstOrFail();
        $this->assertSame('buyer@example.test', $principal->email);
        $this->assertSame('Ana Buyer', $principal->name);
        $this->assertSame('argon2id', password_get_info($principal->credential_hash)['algoName']);
        $this->assertTrue(Hash::check($payload['password'], $principal->credential_hash));
        $this->assertSame(['customer'], $principal->scopes()->pluck('scope')->all());
    }

    public function test_customer_login_is_scoped_to_tenant_and_returns_only_customer_claims_to_the_bff(): void
    {
        $tenant = (string) Str::uuid();
        $principal = $this->principal($tenant, 'customer', 'buyer@example.test', 'correct horse battery staple', ['customer']);

        $this->postJson('/api/v1/auth/customers/login', [
            'tenant_id' => (string) Str::uuid(),
            'email' => 'buyer@example.test',
            'password' => 'correct horse battery staple',
        ])->assertUnauthorized()->assertJsonPath('code', 'invalid_credentials');

        $response = $this->postJson('/api/v1/auth/customers/login', [
            'tenant_id' => $tenant,
            'email' => 'BUYER@example.test',
            'password' => 'correct horse battery staple',
        ])->assertOk()->assertJsonStructure(['token_type', 'access_token', 'expires_in']);

        $this->assertArrayNotHasKey('refresh_token', $response->json());
        $claims = JWT::decode($response->json('access_token'), new Key($this->publicKey, 'RS256'));
        $this->assertSame($principal->id, $claims->sub);
        $this->assertSame($tenant, $claims->tenant_id);
        $this->assertSame('customer', $claims->actor_type);
        $this->assertSame(['customer'], $claims->scopes);
    }

    public function test_invalid_credentials_have_the_same_response_for_unknown_and_wrong_password(): void
    {
        $tenant = (string) Str::uuid();
        $this->principal($tenant, 'customer', 'exists@example.test', 'correct horse battery staple', ['customer']);
        $body = ['tenant_id' => $tenant, 'email' => 'exists@example.test', 'password' => 'wrong password'];
        $wrong = $this->postJson('/api/v1/auth/customers/login', $body);
        $unknown = $this->postJson('/api/v1/auth/customers/login', [...$body, 'email' => 'missing@example.test']);

        $wrong->assertUnauthorized();
        $unknown->assertUnauthorized();
        $this->assertSame($wrong->json(), $unknown->json());
        $this->assertSame('application/problem+json', $wrong->headers->get('Content-Type'));
    }

    public function test_customer_registration_is_rate_limited_per_account_with_problem_details(): void
    {
        $payload = $this->registration();
        foreach (range(1, 3) as $_) {
            $this->postJson('/api/v1/auth/customers/register', $payload)->assertAccepted();
        }

        $response = $this->postJson('/api/v1/auth/customers/register', $payload);
        $response->assertStatus(429)->assertJsonPath('code', 'rate_limited');
        $this->assertSame('application/problem+json', $response->headers->get('Content-Type'));
        $this->assertNotEmpty($response->headers->get('Retry-After'));
    }

    private function registration(): array
    {
        return [
            'tenant_id' => (string) Str::uuid(),
            'name' => ' Ana Buyer ',
            'email' => ' Buyer@Example.test ',
            'password' => 'customer-passphrase-123',
        ];
    }

    private function principal(string $tenant, string $actorType, string $email, string $password, array $scopes): Principal
    {
        $principal = Principal::query()->create([
            'tenant_id' => $tenant,
            'actor_type' => $actorType,
            'email' => $email,
            'credential_hash' => Hash::make($password),
        ]);
        $principal->assignScopes($scopes);
        return $principal;
    }
}
