<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicIdMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_upgrade_backfills_opaque_ids_for_existing_tenants_and_branches(): void
    {
        foreach (['branches', 'tenants'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                $table->dropUnique($tableName.'_public_id_unique');
                $table->dropColumn('public_id');
            });
        }

        $now = now();
        $tenantId = DB::table('tenants')->insertGetId([
            'name' => 'Legacy tenant', 'slug' => 'legacy', 'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('branches')->insert([
            'tenant_id' => $tenantId, 'name' => 'Legacy branch', 'slug' => 'old', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $migration = require base_path('database/migrations/2026_12_04_000002_add_public_ids_to_tenants_and_branches.php');
        $migration->up();

        $tenantPublicId = DB::table('tenants')->where('id', $tenantId)->value('public_id');
        $branchPublicId = DB::table('branches')->where('tenant_id', $tenantId)->value('public_id');

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $tenantPublicId);
        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $branchPublicId);
        $this->assertNotSame((string) $tenantId, $tenantPublicId);

        $migration->down();

        $this->assertFalse(Schema::hasColumn('tenants', 'public_id'));
        $this->assertFalse(Schema::hasColumn('branches', 'public_id'));
    }
}
