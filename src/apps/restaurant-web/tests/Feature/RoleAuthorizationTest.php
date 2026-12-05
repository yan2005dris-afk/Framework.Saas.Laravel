<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_owner_can_provision_staff_and_the_tenant_id_is_server_controlled(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $otherTenant = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $owner = $this->userFor($tenant, 'owner');

        $this->actingAs($owner)->post('http://acme.localhost/staff', [
            'name' => 'Kitchen Staff',
            'email' => 'kitchen@example.com',
            'role' => 'kitchen',
            'password' => 'password',
            'password_confirmation' => 'password',
            'tenant_id' => $otherTenant->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('users', [
            'email' => 'kitchen@example.com',
            'tenant_id' => $tenant->id,
            'role' => 'kitchen',
        ]);
        $this->assertDatabaseMissing('users', ['email' => 'kitchen@example.com', 'tenant_id' => $otherTenant->id]);

        $this->actingAs($owner)->get('http://acme.localhost/staff')->assertOk()->assertSee('kitchen@example.com');
        $this->actingAs($owner)->post('http://acme.localhost/staff', [
            'name' => 'Owner Attempt',
            'email' => 'owner-attempt@example.com',
            'role' => 'owner',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('role');
    }

    public function test_cashier_and_kitchen_cannot_provision_staff(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);

        foreach (['cashier', 'kitchen'] as $role) {
            $this->actingAs($this->userFor($tenant, $role))
                ->post('http://acme.localhost/staff', [
                    'name' => 'New Staff',
                    'email' => $role.'@example.com',
                    'role' => 'cashier',
                    'password' => 'password',
                    'password_confirmation' => 'password',
                ])
                ->assertForbidden();
        }

        $this->assertDatabaseCount('users', 2);
    }

    public function test_only_an_owner_can_manage_the_catalog(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $owner = $this->userFor($tenant, 'owner');
        $cashier = $this->userFor($tenant, 'cashier');
        $kitchen = $this->userFor($tenant, 'kitchen');
        $product = $tenant->products()->create([
            'name' => 'Widget', 'price' => '5.30', 'stock' => 5, 'is_active' => true,
        ]);

        $this->actingAs($owner)->get('http://acme.localhost/products')->assertOk();
        $this->actingAs($cashier)->get('http://acme.localhost/products')->assertForbidden();
        $this->actingAs($kitchen)->patch("http://acme.localhost/products/{$product->id}", [
            'name' => 'Changed', 'price' => '5.30', 'stock' => 5,
        ])->assertForbidden();
    }

    public function test_cashier_operates_orders_while_kitchen_can_only_update_preparation(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $owner = $this->userFor($tenant, 'owner');
        $cashier = $this->userFor($tenant, 'cashier');
        $kitchen = $this->userFor($tenant, 'kitchen');
        $customer = $tenant->customers()->create(['name' => 'Customer']);
        $product = $tenant->products()->create([
            'name' => 'Widget', 'price' => '5.30', 'stock' => 5, 'is_active' => true,
        ]);
        $order = $tenant->orders()->create([
            'customer_id' => $customer->id, 'status' => 'pending', 'total' => '5.30',
        ]);
        app(TenantManager::class)->setTenant($tenant);
        $order->items()->create([
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => '5.30', 'subtotal' => '5.30',
        ]);

        $payload = ['customer_id' => $customer->id, 'items' => [['product_id' => $product->id, 'quantity' => 1]]];
        $this->actingAs($owner)->get('http://acme.localhost/orders')->assertOk();
        $this->actingAs($owner)->get('http://acme.localhost/cashier/orders')->assertOk();
        $this->actingAs($owner)->get('http://acme.localhost/kitchen/orders')->assertOk();
        $this->actingAs($owner)->post('http://acme.localhost/orders', $payload)->assertRedirect();
        $this->actingAs($cashier)->post('http://acme.localhost/orders', $payload)->assertRedirect();
        $this->actingAs($kitchen)->post('http://acme.localhost/orders', $payload)->assertForbidden();
        $this->actingAs($kitchen)->get('http://acme.localhost/orders')->assertOk();
        $this->actingAs($cashier)->get('http://acme.localhost/cashier/orders')->assertOk();
        $this->actingAs($cashier)->get('http://acme.localhost/kitchen/orders')->assertForbidden();
        $this->actingAs($kitchen)->get('http://acme.localhost/cashier/orders')->assertForbidden();
        $this->actingAs($kitchen)->get('http://acme.localhost/kitchen/orders')->assertOk()->assertSee('Widget');
        $this->actingAs($kitchen)->get("http://acme.localhost/orders/{$order->id}")->assertOk();
        $this->actingAs($kitchen)->patch("http://acme.localhost/orders/{$order->id}/status", [
            'status' => 'preparing',
        ])->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'preparing']);
        $this->actingAs($kitchen)->patch("http://acme.localhost/orders/{$order->id}/status", [
            'status' => 'ready',
        ])->assertRedirect();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'ready']);
        $this->actingAs($kitchen)->patch("http://acme.localhost/orders/{$order->id}/status", [
            'status' => 'completed',
        ])->assertForbidden();
        $this->actingAs($kitchen)->patch("http://acme.localhost/orders/{$order->id}/status", [
            'status' => 'cancelled',
        ])->assertForbidden();
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'ready']);
    }

    public function test_staff_and_order_routes_fail_closed_for_another_tenant(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $otherTenant = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $cashier = $this->userFor($tenant, 'cashier');
        $foreignOrder = $otherTenant->orders()->create([
            'customer_id' => $otherTenant->customers()->create(['name' => 'Foreign'])->id,
            'status' => 'pending',
            'total' => '1.00',
        ]);

        $this->actingAs($cashier)
            ->get("http://acme.localhost/orders/{$foreignOrder->id}")
            ->assertNotFound();
        $this->actingAs($cashier)->get('http://acme.localhost/cashier/orders')->assertOk()->assertDontSee('Foreign');
        $this->get('http://localhost/orders')->assertForbidden();
        $this->get('http://localhost/staff')->assertForbidden();
    }

    private function userFor(Tenant $tenant, string $role): User
    {
        return User::factory()->create(['tenant_id' => $tenant->id, 'role' => $role]);
    }
}
