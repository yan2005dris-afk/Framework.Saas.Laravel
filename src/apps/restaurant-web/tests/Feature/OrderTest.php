<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_uses_server_prices_and_reserves_then_releases_stock_once(): void
    {
        [$tenant, $user, $customer, $product] = $this->makeTenantData();

        $response = $this->actingAs($user)->post('http://acme.localhost/orders', [
            'customer_id' => $customer->id,
            'items' => [
                ['product_id' => $product->id, 'quantity' => 2],
                ['product_id' => $product->id, 'quantity' => 3],
            ],
            'unit_price' => '0.01',
            'total' => '0.01',
        ]);

        $order = Order::query()->firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame('26.50', $order->total);
        $this->assertTrue($order->inventory_reserved);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => '5.30',
            'subtotal' => '26.50',
        ]);

        $this->assertSame(15, $product->fresh()->stock);

        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'ready'])->assertSessionHasErrors('status');
        $this->assertSame(15, $product->fresh()->stock);
        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'preparing'])->assertRedirect();
        $this->assertSame(15, $product->fresh()->stock);

        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'ready'])->assertRedirect();
        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'cancelled'])->assertRedirect();
        $this->assertFalse($order->fresh()->inventory_reserved);
        $this->assertSame(20, $product->fresh()->stock);

        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame(20, $product->fresh()->stock);

        $this->actingAs($user)->post('http://acme.localhost/orders', [
            'customer_id' => $customer->id,
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect();
        $completed = Order::query()->latest('id')->firstOrFail();
        foreach (['preparing', 'ready', 'completed'] as $status) {
            $this->patch("http://acme.localhost/orders/{$completed->id}/status", ['status' => $status])->assertRedirect();
        }
        $this->patch("http://acme.localhost/orders/{$completed->id}/status", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertFalse($completed->fresh()->inventory_reserved);
        $this->assertSame(19, $product->fresh()->stock);
    }

    public function test_cancelling_a_legacy_pending_order_does_not_restore_unreserved_stock(): void
    {
        [$tenant, $user, $customer, $product] = $this->makeTenantData(stock: 20);
        $order = $tenant->orders()->create([
            'customer_id' => $customer->id, 'status' => 'pending', 'total' => '5.30',
        ]);
        app(TenantManager::class)->setTenant($tenant);
        $order->items()->create([
            'product_id' => $product->id, 'quantity' => 1, 'unit_price' => '5.30', 'subtotal' => '5.30',
        ]);

        $this->assertFalse($order->fresh()->inventory_reserved);
        $this->actingAs($user)
            ->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'cancelled'])
            ->assertRedirect();

        $this->assertSame(20, $product->fresh()->stock);
    }

    public function test_order_creation_rejects_insufficient_stock_without_creating_an_order(): void
    {
        [, $user, $customer, $product] = $this->makeTenantData(stock: 2);

        $this->actingAs($user)
            ->post('http://acme.localhost/orders', [
                'customer_id' => $customer->id,
                'items' => [
                    ['product_id' => $product->id, 'quantity' => 2],
                    ['product_id' => $product->id, 'quantity' => 1],
                ],
            ])
            ->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_public_catalog_is_active_and_tenant_scoped_and_guest_checkout_ignores_tampered_totals(): void
    {
        [$tenant, , , $product] = $this->makeTenantData();
        $inactive = $tenant->products()->create([
            'name' => 'Hidden', 'price' => '1.00', 'stock' => 5, 'is_active' => false,
        ]);
        $otherTenant = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $foreign = $otherTenant->products()->create([
            'name' => 'Foreign', 'price' => '1.00', 'stock' => 5, 'is_active' => true,
        ]);

        $this->get('http://acme.localhost/menu')
            ->assertOk()
            ->assertSee($tenant->name)
            ->assertSee($product->name)
            ->assertDontSee($inactive->name)
            ->assertDontSee($foreign->name);

        $this->post('http://acme.localhost/checkout', [
            'customer_name' => 'Guest Customer',
            'customer_phone' => '555-0100',
            'tenant_id' => $otherTenant->id,
            'items' => [['product_id' => $product->id, 'quantity' => 2, 'unit_price' => '0.01']],
            'total' => '0.01',
        ])->assertRedirect(route('orders.public.catalog'));

        $order = Order::query()->firstOrFail();
        $this->assertSame($tenant->id, $order->tenant_id);
        $this->assertSame('10.60', $order->total);
        $this->assertSame('Guest Customer', $order->customer->name);
        $this->assertSame(18, $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'unit_price' => '5.30']);
    }

    public function test_guest_checkout_rejects_foreign_products_and_rolls_back_customer_on_stock_shortage(): void
    {
        [$tenant, , , $product] = $this->makeTenantData(stock: 1);
        $otherTenant = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $foreign = $otherTenant->products()->create([
            'name' => 'Foreign', 'price' => '1.00', 'stock' => 5, 'is_active' => true,
        ]);

        $this->post('http://acme.localhost/checkout', [
            'customer_name' => 'Guest Customer', 'customer_phone' => '555-0100',
            'items' => [['product_id' => $foreign->id, 'quantity' => 1]],
        ])->assertNotFound();

        $inactive = $tenant->products()->create([
            'name' => 'Hidden', 'price' => '1.00', 'stock' => 5, 'is_active' => false,
        ]);
        $this->post('http://acme.localhost/checkout', [
            'customer_name' => 'Guest Customer', 'customer_phone' => '555-0100',
            'items' => [['product_id' => $inactive->id, 'quantity' => 1]],
        ])->assertNotFound();

        $this->from('http://acme.localhost/menu')->post('http://acme.localhost/checkout', [
            'customer_name' => 'Guest Customer', 'customer_phone' => '555-0100',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
        ])->assertSessionHasErrors('items');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 1);
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_order_creation_rejects_customers_and_products_from_another_tenant(): void
    {
        [, $user, $customer] = $this->makeTenantData();
        $other = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $otherCustomer = $other->customers()->create(['name' => 'Foreign customer']);
        $otherProduct = $other->products()->create([
            'name' => 'Foreign product', 'price' => '1.00', 'stock' => 1, 'is_active' => true,
        ]);

        $this->actingAs($user)->post('http://acme.localhost/orders', [
            'customer_id' => $otherCustomer->id,
            'items' => [['product_id' => $otherProduct->id, 'quantity' => 1]],
        ])->assertSessionHasErrors(['customer_id', 'items.0.product_id']);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_tenant_models_return_no_rows_without_a_resolved_tenant(): void
    {
        [$tenant, , , $product] = $this->makeTenantData();
        $this->assertSame($tenant->id, $product->tenant_id);

        app(TenantManager::class)->clear();
        $this->assertSame(0, Product::query()->count());
    }

    public function test_product_catalog_creates_and_updates_products_for_the_current_tenant(): void
    {
        [$tenant, $user] = $this->makeTenantData(role: User::ROLE_OWNER);

        $this->actingAs($user)->post('http://acme.localhost/products', [
            'name' => 'New product', 'price' => '12.40', 'stock' => 4, 'is_active' => '1',
            'tenant_id' => Tenant::create(['name' => 'Globex', 'slug' => 'globex'])->id,
        ])->assertRedirect(route('products.index'));

        $product = Product::query()->where('name', 'New product')->firstOrFail();
        $this->assertSame($tenant->id, $product->tenant_id);
        $this->patch("http://acme.localhost/products/{$product->id}", [
            'name' => 'New product', 'price' => '12.40', 'stock' => 0,
        ])->assertRedirect(route('products.index'));
        $this->assertFalse($product->fresh()->is_active);

        $this->from('http://acme.localhost/products')->post('http://acme.localhost/products', [
            'name' => 'Invalid price', 'price' => '-1.00', 'stock' => 1,
        ])->assertSessionHasErrors('price');
    }

    public function test_central_request_clears_stale_singleton_tenant_context(): void
    {
        [$tenant, $user] = $this->makeTenantData();
        app(TenantManager::class)->setTenant($tenant);

        $this->actingAs($user)->get('http://localhost/')->assertOk();

        $this->assertNull(app(TenantManager::class)->id());
        $this->assertSame(0, Product::query()->count());
        $this->post('http://localhost/products', [
            'name' => 'Central product', 'price' => '1.00', 'stock' => 1,
        ])->assertNotFound();
        $this->get('http://localhost/menu')->assertNotFound();
        $this->post('http://localhost/checkout', [])->assertNotFound();
    }

    public function test_order_list_filters_by_status_and_date(): void
    {
        [$tenant, $user, $customer] = $this->makeTenantData();
        $pending = $tenant->orders()->create([
            'customer_id' => $customer->id, 'status' => 'pending', 'total' => '10.00',
        ]);
        $cancelled = $tenant->orders()->create([
            'customer_id' => $customer->id, 'status' => 'cancelled', 'total' => '10.00',
        ]);

        $this->actingAs($user)
            ->get('http://acme.localhost/orders?status=pending&from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertSee((string) $pending->id)
            ->assertSee('Customer')
            ->assertDontSee('>'.$cancelled->id.'</a>');
    }

    /** @return array{Tenant, User, Customer, Product} */
    private function makeTenantData(int $stock = 20, string $role = User::ROLE_CASHIER): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'role' => $role]);
        $customer = $tenant->customers()->create(['name' => 'Customer']);
        $product = $tenant->products()->create([
            'name' => 'Widget', 'price' => '5.30', 'stock' => $stock, 'is_active' => true,
        ]);

        return [$tenant, $user, $customer, $product];
    }
}
