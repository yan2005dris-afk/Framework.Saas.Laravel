<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\RestaurantTable;
use App\Models\Tenant;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TableQrPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_table_has_an_opaque_public_id_and_a_scoped_qr_hash(): void
    {
        [$tenant, $branch] = $this->tenantAndBranch('acme');
        $table = $branch->tables()->create([
            'tenant_id' => $tenant->id,
            'name' => 'Mesa 4',
            'seats' => 4,
        ]);
        $rawToken = str_repeat('a', 64);
        $qr = $table->qrTokens()->create([
            'tenant_id' => $tenant->id,
            'branch_id' => $branch->id,
            'token_hash' => hash('sha256', $rawToken),
        ]);

        self::assertNotSame((string) $table->id, $table->public_id);
        self::assertSame($tenant->id, $qr->tenant_id);
        self::assertSame($branch->id, $qr->branch_id);
        self::assertSame(hash('sha256', $rawToken), $qr->token_hash);
        self::assertArrayNotHasKey('token', $qr->getAttributes());
    }

    public function test_database_rejects_a_table_linked_to_another_tenants_branch(): void
    {
        [, $branch] = $this->tenantAndBranch('first');
        [$otherTenant] = $this->tenantAndBranch('second');

        $this->expectException(QueryException::class);
        RestaurantTable::query()->create([
            'tenant_id' => $otherTenant->id,
            'branch_id' => $branch->id,
            'name' => 'Cross-tenant table',
            'seats' => 2,
        ]);
    }

    public function test_qr_hashes_are_unique_and_revocation_is_persisted(): void
    {
        [$tenant, $branch] = $this->tenantAndBranch('acme');
        $table = $branch->tables()->create(['tenant_id' => $tenant->id, 'name' => 'Mesa 1', 'seats' => 2]);
        $hash = hash('sha256', str_repeat('b', 64));
        $table->qrTokens()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'token_hash' => $hash]);
        $table->qrTokens()->firstOrFail()->forceFill(['revoked_at' => now()])->save();

        self::assertNotNull($table->qrTokens()->firstOrFail()->revoked_at);

        $this->expectException(QueryException::class);
        $table->qrTokens()->create(['tenant_id' => $tenant->id, 'branch_id' => $branch->id, 'token_hash' => $hash]);
    }

    /** @return array{Tenant, Branch} */
    private function tenantAndBranch(string $slug): array
    {
        $tenant = Tenant::query()->create(['name' => $slug, 'slug' => $slug, 'currency' => 'USD']);
        $branch = $tenant->branches()->create(['name' => 'Main', 'slug' => 'main']);

        return [$tenant, $branch];
    }
}
