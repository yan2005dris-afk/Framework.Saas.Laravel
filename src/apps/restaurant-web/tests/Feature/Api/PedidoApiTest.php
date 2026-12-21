<?php

namespace Tests\Feature\Api;

use App\Jobs\ProcessOrderJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Jwt;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PedidoApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_a_valid_bearer_token(): void
    {
        $this->postJson('/api/v1/pedidos', [])->assertUnauthorized();

        $this->withToken('not-a-jwt')
            ->postJson('/api/v1/pedidos', [])
            ->assertUnauthorized();
    }

    public function test_api_creates_order_for_the_token_tenant_and_dispatches_the_worker_job(): void
    {
        Queue::fake();
        [$tenant, , $token, $product] = $this->makeTenant('acme');

        $response = $this->withToken($token)->postJson('/api/v1/pedidos', [
            'customer_name' => 'Cliente API',
            'customer_email' => 'api@example.test',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('status', 'pending')
            ->assertJsonPath('total', '10.60')
            ->assertJsonPath('customer.name', 'Cliente API');

        $order = Order::query()->withoutGlobalScopes()->firstOrFail();
        $this->assertSame($tenant->id, $order->tenant_id);
        $this->assertSame(8, $product->fresh()->stock);

        Queue::assertPushed(ProcessOrderJob::class, fn (ProcessOrderJob $job): bool => $job->orderId === $order->id
            && $job->event === 'order.created'
            && $job->afterCommit === true);
    }

    public function test_api_rejects_products_from_another_tenant(): void
    {
        [, , $token] = $this->makeTenant('acme');
        [, , , $foreignProduct] = $this->makeTenant('globex');

        $this->withToken($token)->postJson('/api/v1/pedidos', [
            'customer_name' => 'Cliente API',
            'items' => [['product_id' => $foreignProduct->id, 'quantity' => 1]],
        ])->assertNotFound();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_api_updates_status_and_dispatches_the_worker_job(): void
    {
        Queue::fake();
        [$tenant, $user, $token] = $this->makeTenant('acme');
        $order = $this->makeOrder($tenant, $user);

        $this->withToken($token)
            ->putJson("/api/v1/pedidos/{$order->id}/estado", ['status' => 'preparing'])
            ->assertOk()
            ->assertJsonPath('status', 'preparing');

        Queue::assertPushed(ProcessOrderJob::class, fn (ProcessOrderJob $job): bool => $job->orderId === $order->id
            && $job->event === 'order.status_changed'
            && $job->afterCommit === true);
    }

    public function test_api_rejects_invalid_status_transitions(): void
    {
        [$tenant, $user, $token] = $this->makeTenant('acme');
        $order = $this->makeOrder($tenant, $user);

        $this->withToken($token)
            ->putJson("/api/v1/pedidos/{$order->id}/estado", ['status' => 'completed'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_api_cannot_read_or_update_another_tenants_order(): void
    {
        [$tenant, $user] = $this->makeTenant('acme');
        [, , $globexToken] = $this->makeTenant('globex');
        $order = $this->makeOrder($tenant, $user);

        $this->withToken($globexToken)->getJson("/api/v1/pedidos/{$order->id}")->assertNotFound();
        $this->withToken($globexToken)
            ->putJson("/api/v1/pedidos/{$order->id}/estado", ['status' => 'preparing'])
            ->assertNotFound();

        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_api_validates_the_order_payload(): void
    {
        [, , $token] = $this->makeTenant('acme');

        $this->withToken($token)->postJson('/api/v1/pedidos', [
            'items' => [['product_id' => 0, 'quantity' => 0]],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_name', 'items.0.product_id', 'items.0.quantity']);
    }

    public function test_health_endpoint_reports_database_and_redis(): void
    {
        $this->app->instance('redis', new class
        {
            public function connection(): object
            {
                return new class
                {
                    public function ping(): bool
                    {
                        return true;
                    }
                };
            }
        });

        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('checks.database', 'ok')
            ->assertJsonPath('checks.redis', 'ok');
    }

    /** @return array{Tenant, User, string, Product} */
    private function makeTenant(string $slug): array
    {
        $tenant = Tenant::create(['name' => ucfirst($slug), 'slug' => $slug]);
        $user = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);
        $product = $tenant->products()->create([
            'name' => "Producto {$slug}",
            'price' => '5.30',
            'stock' => 10,
            'is_active' => true,
        ]);
        $token = Jwt::issue([
            'sub' => $user->id,
            'tenant_id' => $tenant->id,
            'tenant_slug' => $tenant->slug,
            'role' => User::ROLE_OWNER,
        ]);

        return [$tenant, $user, $token, $product];
    }

    private function makeOrder(Tenant $tenant, User $user): Order
    {
        app(TenantManager::class)->setTenant($tenant);

        try {
            $customer = Customer::create(['name' => 'Cliente', 'tenant_id' => $tenant->id]);
            $product = Product::query()->firstOrFail();

            $order = Order::create([
                'customer_id' => $customer->id,
                'status' => 'pending',
                'total' => '5.30',
                'inventory_reserved' => false,
            ]);
            $order->items()->create([
                'tenant_id' => $tenant->id,
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => '5.30',
                'subtotal' => '5.30',
            ]);

            return $order;
        } finally {
            app(TenantManager::class)->clear();
        }
    }
}
