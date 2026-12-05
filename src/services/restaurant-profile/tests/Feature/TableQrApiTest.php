<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Models\TableQrToken;
use App\Models\Tenant;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TableQrApiTest extends TestCase
{
    use RefreshDatabase;

    private string $privateKey = '';
    private string $publicKeyPath;

    protected function setUp(): void
    {
        parent::setUp();
        $pair = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        openssl_pkey_export($pair, $this->privateKey);
        $details = openssl_pkey_get_details($pair);
        $this->publicKeyPath = tempnam(sys_get_temp_dir(), 'profile-jwt-');
        file_put_contents($this->publicKeyPath, $details['key']);
        config([
            'identity.issuer' => 'https://identity.test',
            'identity.audience' => 'restaurant-services',
            'identity.public_key_paths' => ['test-key' => $this->publicKeyPath],
        ]);
    }

    protected function tearDown(): void
    {
        @unlink($this->publicKeyPath);
        parent::tearDown();
    }

    public function test_owner_can_create_and_list_a_table_without_persisting_the_raw_qr_secret(): void
    {
        [$tenant, $branch] = $this->tenantAndBranch('acme');
        $token = $this->accessToken($tenant->public_id);

        $response = $this->withToken($token)->postJson('/api/v1/tenants/acme/branches/main/tables', [
            'name' => 'Mesa 4', 'seats' => 4,
        ])->assertCreated();

        $rawToken = $response->json('qr_token');
        self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $rawToken);
        $this->assertDatabaseHas('table_qr_tokens', ['token_hash' => hash('sha256', $rawToken)]);
        self::assertSame(1, TableQrToken::query()->count());
        self::assertSame($branch->public_id, $response->json('table.branch_id'));
        self::assertArrayNotHasKey('token', TableQrToken::query()->firstOrFail()->getAttributes());

        $this->withToken($token)->getJson('/api/v1/tenants/acme/branches/main/tables')
            ->assertOk()->assertJsonPath('tables.0.name', 'Mesa 4');
    }

    public function test_qr_resolution_rotation_and_revocation_use_the_body_token(): void
    {
        [$tenant, $branch] = $this->tenantAndBranch('acme');
        $table = $branch->tables()->create(['tenant_id' => $tenant->id, 'name' => 'Mesa 1', 'seats' => 2]);
        $raw = str_repeat('a', 64);
        $table->qrTokens()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'token_hash' => hash('sha256', $raw)]);

        $this->postJson('/api/v1/qr/resolve', ['token' => strtoupper($raw)])->assertOk()
            ->assertJsonPath('tenant.id', $tenant->public_id)
            ->assertJsonPath('branch.id', $branch->public_id)
            ->assertJsonPath('table.id', $table->public_id);

        $response = $this->withToken($this->accessToken($tenant->public_id))
            ->postJson('/api/v1/tables/'.$table->public_id.'/qr')->assertOk();
        $replacement = $response->json('qr_token');
        $this->postJson('/api/v1/qr/resolve', ['token' => $raw])->assertNotFound();
        $this->postJson('/api/v1/qr/resolve', ['token' => $replacement])->assertOk();

        $this->withToken($this->accessToken($tenant->public_id))
            ->deleteJson('/api/v1/tables/'.$table->public_id.'/qr')->assertNoContent();
        $this->postJson('/api/v1/qr/resolve', ['token' => $replacement])->assertNotFound();
    }

    public function test_owner_routes_reject_missing_invalid_and_wrong_tenant_credentials(): void
    {
        [$tenant] = $this->tenantAndBranch('acme');
        [$otherTenant, $otherBranch] = $this->tenantAndBranch('other');
        $uri = '/api/v1/tenants/acme/branches/main/tables';

        $this->postJson($uri, ['name' => 'Mesa', 'seats' => 2])->assertUnauthorized();
        $this->withToken('not-a-jwt')->postJson($uri, ['name' => 'Mesa', 'seats' => 2])->assertUnauthorized();
        $this->withToken($this->accessToken($otherTenant->public_id))
            ->postJson($uri, ['name' => 'Mesa', 'seats' => 2])->assertForbidden();
        $this->withToken($this->accessToken($tenant->public_id, ['cashier']))
            ->postJson($uri, ['name' => 'Mesa', 'seats' => 2])->assertForbidden();
        $this->withToken($this->accessToken($tenant->public_id, overrides: ['aud' => 'another-service']))
            ->postJson($uri, ['name' => 'Mesa', 'seats' => 2])->assertUnauthorized();

        $otherTable = $otherBranch->tables()->create([
            'tenant_id' => $otherTenant->id, 'name' => 'Private table', 'seats' => 2,
        ]);
        $this->withToken($this->accessToken($tenant->public_id))
            ->postJson('/api/v1/tables/'.$otherTable->public_id.'/qr')->assertForbidden();
        $this->withToken($this->accessToken($tenant->public_id))
            ->postJson($uri, ['name' => 'Injected tenant', 'seats' => 2, 'tenant_id' => $otherTenant->public_id])
            ->assertUnprocessable();
    }

    public function test_qr_failures_are_not_found_and_malformed_input_is_validation_error(): void
    {
        [$tenant, $branch] = $this->tenantAndBranch('acme');
        $table = $branch->tables()->create(['tenant_id' => $tenant->id, 'name' => 'Mesa', 'seats' => 2]);
        $expired = str_repeat('c', 64);
        $table->qrTokens()->create([
            'tenant_id' => $tenant->id, 'branch_id' => $branch->id,
            'token_hash' => hash('sha256', $expired), 'expires_at' => now()->subSecond(),
        ]);

        $this->postJson('/api/v1/qr/resolve', ['token' => str_repeat('z', 64)])->assertUnprocessable();
        $this->postJson('/api/v1/qr/resolve', ['token' => str_repeat('a', 64), 'tenant_id' => (string) Str::uuid()])->assertUnprocessable();
        $this->postJson('/api/v1/qr/resolve', ['token' => str_repeat('d', 64)])->assertNotFound();
        $this->postJson('/api/v1/qr/resolve', ['token' => $expired])->assertNotFound();
        $this->postJson('/api/v1/qr/resolve', [])->assertUnprocessable();
    }

    public function test_public_qr_resolution_is_rate_limited(): void
    {
        config(['cache.default' => 'database']);

        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->postJson('/api/v1/qr/resolve', ['token' => str_repeat('e', 64)])->assertNotFound();
        }

        $this->postJson('/api/v1/qr/resolve', ['token' => str_repeat('e', 64)])->assertStatus(429);
    }

    private function tenantAndBranch(string $slug): array
    {
        $tenant = Tenant::query()->create(['name' => $slug, 'slug' => $slug, 'currency' => 'USD']);
        $branch = $tenant->branches()->create(['name' => 'Main', 'slug' => 'main']);

        return [$tenant, $branch];
    }

    private function accessToken(
        string $tenantId,
        array $scopes = ['owner'],
        string $actorType = 'staff',
        array $overrides = [],
    ): string
    {
        $now = time();

        return JWT::encode([
            'iss' => 'https://identity.test', 'sub' => (string) Str::uuid(),
            'aud' => 'restaurant-services', 'iat' => $now, 'exp' => $now + 300,
            'jti' => (string) Str::uuid(), 'tenant_id' => $tenantId,
            'actor_type' => $actorType, 'scopes' => $scopes,
            ...$overrides,
        ], $this->privateKey, 'RS256', 'test-key');
    }
}
