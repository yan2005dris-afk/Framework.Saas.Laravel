<?php

namespace Tests\Feature;

use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_migration_preserves_buyer_and_order_identity(): void
    {
        $migration = require database_path('migrations/2026_12_04_100005_rename_contacts_to_customers.php');
        $migration->down();

        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $now = now();
        $contactId = DB::table('contacts')->insertGetId([
            'tenant_id' => $tenant->id,
            'name' => 'María López',
            'email' => 'maria@example.test',
            'phone' => '555-0142',
            'company' => 'Old CRM value',
            'notes' => 'Old CRM note',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('contacts')->insert([
            'tenant_id' => $tenant->id,
            'name' => 'Comprador sin pedidos',
            'email' => null,
            'phone' => null,
            'company' => null,
            'notes' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $orderId = DB::table('orders')->insertGetId([
            'tenant_id' => $tenant->id,
            'contact_id' => $contactId,
            'status' => 'pending',
            'total' => '18.50',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $migration->up();

        $this->assertDatabaseHas('customers', [
            'id' => $contactId,
            'tenant_id' => $tenant->id,
            'name' => 'María López',
            'email' => 'maria@example.test',
            'phone' => '555-0142',
        ]);
        $this->assertDatabaseHas('orders', [
            'id' => $orderId,
            'tenant_id' => $tenant->id,
            'customer_id' => $contactId,
            'total' => '18.50',
        ]);
        $this->assertDatabaseHas('customers', [
            'tenant_id' => $tenant->id,
            'name' => 'Comprador sin pedidos',
        ]);
        $this->assertSame(2, DB::table('customers')->count());
        $this->assertSame(1, DB::table('orders')->count());
        $this->assertFalse(Schema::hasTable('contacts'));
        $this->assertFalse(Schema::hasColumn('customers', 'company'));
        $this->assertFalse(Schema::hasColumn('customers', 'notes'));
    }
}
