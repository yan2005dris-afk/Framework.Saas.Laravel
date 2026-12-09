<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_search_returns_only_current_tenant_matches(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_CASHIER]);
        $tenant->customers()->create(['name' => 'Ana Lopez', 'email' => 'ana@example.test']);
        $tenant->customers()->create(['name' => 'Bruno Diaz', 'email' => 'bruno@example.test']);

        $other = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $other->customers()->create(['name' => 'Ana Externa']);

        $this->actingAs($user)
            ->getJson('http://acme.localhost/customers/search?q=ana')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.name', 'Ana Lopez');
    }

    public function test_kitchen_staff_cannot_search_customers(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_KITCHEN]);

        $this->actingAs($user)
            ->getJson('http://acme.localhost/customers/search?q=ana')
            ->assertForbidden();
    }
}
