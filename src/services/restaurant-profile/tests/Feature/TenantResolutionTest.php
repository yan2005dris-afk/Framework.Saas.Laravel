<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantResolutionTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_resolves_tenant_without_a_branch(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme', 'slug' => 'acme', 'country_code' => 'EC',
            'timezone' => 'America/Guayaquil', 'currency' => 'USD', 'locale' => 'es_EC',
        ]);

        $this->getJson('/api/v1/tenants/acme')->assertOk()->assertExactJson([
            'tenant' => ['id' => $tenant->public_id, 'name' => 'Acme', 'slug' => 'acme'],
            'country' => 'EC', 'timezone' => 'America/Guayaquil', 'currency' => 'USD', 'locale' => 'es_EC',
        ]);
    }

    public function test_unknown_tenant_slug_is_not_resolved_without_a_branch(): void
    {
        $this->getJson('/api/v1/tenants/missing')->assertNotFound();
    }

    public function test_profile_resolves_tenant_and_branch_from_server_side_slugs(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme', 'slug' => 'acme', 'country_code' => 'EC',
            'timezone' => 'America/Guayaquil', 'currency' => 'USD', 'locale' => 'es_EC',
        ]);
        $branch = Branch::query()->create(['tenant_id' => $tenant->id, 'name' => 'Centro', 'slug' => 'centro']);

        $response = $this->getJson('/api/v1/tenants/acme/branches/centro')->assertOk()->assertExactJson([
            'tenant' => ['id' => $tenant->public_id, 'name' => 'Acme', 'slug' => 'acme'],
            'branch' => ['id' => $branch->public_id, 'name' => 'Centro', 'slug' => 'centro'],
            'country' => 'EC', 'timezone' => 'America/Guayaquil', 'currency' => 'USD', 'locale' => 'es_EC',
        ]);

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $tenant->public_id);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $branch->public_id);
        $this->assertNotSame((string) $tenant->id, $tenant->public_id);
        $this->assertNotSame((string) $branch->id, $branch->public_id);
        $response->assertJsonMissingPath('tenant_id');
    }

    public function test_unknown_tenant_branch_pair_is_not_resolved(): void
    {
        $tenant = Tenant::query()->create([
            'name' => 'Acme', 'slug' => 'acme', 'country_code' => 'EC',
            'timezone' => 'America/Guayaquil', 'currency' => 'USD', 'locale' => 'es_EC',
        ]);
        Branch::query()->create(['tenant_id' => $tenant->id, 'name' => 'Centro', 'slug' => 'centro']);

        $this->getJson('/api/v1/tenants/other/branches/centro')->assertNotFound();
    }
}
