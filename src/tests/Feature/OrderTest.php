<?php

namespace Tests\Feature;

use App\Models\Contact;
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

    public function test_order_prices_are_captured_and_confirmation_and_cancellation_mutate_stock_once(): void
    {
        [$tenant, $user, $contact, $product] = $this->makeTenantData();

        $response = $this->actingAs($user)->post('http://acme.localhost/orders', [
            'contact_id' => $contact->id,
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
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'quantity' => 5,
            'unit_price' => '5.30',
            'subtotal' => '26.50',
        ]);

        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'confirmed'])->assertRedirect();
        $this->assertSame(15, $product->fresh()->stock);

        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'preparing'])->assertRedirect();
        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'cancelled'])->assertRedirect();
        $this->assertSame(20, $product->fresh()->stock);

        $this->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'cancelled'])->assertSessionHasErrors('status');
        $this->assertSame(20, $product->fresh()->stock);
    }

    public function test_stock_shortage_keeps_order_pending_and_stock_unchanged(): void
    {
        [, $user, $contact, $product] = $this->makeTenantData(stock: 2);
        app(TenantManager::class)->setTenant($product->tenant);
        $order = Order::create(['contact_id' => $contact->id, 'status' => 'pending', 'total' => '15.90']);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 3,
            'unit_price' => '5.30',
            'subtotal' => '15.90',
        ]);

        $this->actingAs($user)
            ->patch("http://acme.localhost/orders/{$order->id}/status", ['status' => 'confirmed'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $order->fresh()->status);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_order_creation_rejects_contacts_and_products_from_another_tenant(): void
    {
        [, $user, $contact] = $this->makeTenantData();
        $other = Tenant::create(['name' => 'Globex', 'slug' => 'globex']);
        $otherContact = $other->contacts()->create(['name' => 'Foreign contact']);
        $otherProduct = $other->products()->create([
            'name' => 'Foreign product', 'price' => '1.00', 'stock' => 1, 'is_active' => true,
        ]);

        $this->actingAs($user)->post('http://acme.localhost/orders', [
            'contact_id' => $otherContact->id,
            'items' => [['product_id' => $otherProduct->id, 'quantity' => 1]],
        ])->assertSessionHasErrors(['contact_id', 'items.0.product_id']);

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
    }

    public function test_order_list_filters_by_status_and_date(): void
    {
        [$tenant, $user, $contact] = $this->makeTenantData();
        $pending = $tenant->orders()->create([
            'contact_id' => $contact->id, 'status' => 'pending', 'total' => '10.00',
        ]);
        $cancelled = $tenant->orders()->create([
            'contact_id' => $contact->id, 'status' => 'cancelled', 'total' => '10.00',
        ]);

        $this->actingAs($user)
            ->get('http://acme.localhost/orders?status=pending&from='.today()->toDateString().'&to='.today()->toDateString())
            ->assertOk()
            ->assertSee((string) $pending->id)
            ->assertSee('Customer')
            ->assertDontSee('>'.$cancelled->id.'</a>');
    }

    /** @return array{Tenant, User, Contact, Product} */
    private function makeTenantData(int $stock = 20, string $role = User::ROLE_CASHIER): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'role' => $role]);
        $contact = $tenant->contacts()->create(['name' => 'Customer']);
        $product = $tenant->products()->create([
            'name' => 'Widget', 'price' => '5.30', 'stock' => $stock, 'is_active' => true,
        ]);

        return [$tenant, $user, $contact, $product];
    }
}
