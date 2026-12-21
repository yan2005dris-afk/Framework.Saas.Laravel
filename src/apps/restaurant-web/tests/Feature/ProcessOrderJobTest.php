<?php

namespace Tests\Feature;

use App\Jobs\ProcessOrderJob;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\Tenant;
use App\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcessOrderJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_records_the_event_idempotently_for_the_order_tenant(): void
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        app(TenantManager::class)->setTenant($tenant);
        $customer = Customer::create(['name' => 'Cliente']);
        $product = Product::create([
            'name' => 'Producto', 'price' => '5.30', 'stock' => 10, 'is_active' => true,
        ]);
        $order = Order::create([
            'customer_id' => $customer->id, 'status' => 'pending', 'total' => '5.30',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => '5.30',
            'subtotal' => '5.30',
        ]);
        app(TenantManager::class)->clear();

        $job = new ProcessOrderJob($order->id, 'order.created', ['source' => 'test']);
        $job->handle();
        $job->handle();

        $this->assertDatabaseCount('order_events', 1);
        $tenancy = app(TenantManager::class);
        $tenancy->setTenant($tenant);
        try {
            $event = OrderEvent::query()->firstOrFail();
            $this->assertSame($tenant->id, $event->tenant_id);
            $this->assertSame('order.created', $event->event);
            $this->assertSame(['source' => 'test'], $event->payload);
            $this->assertNotNull($event->processed_at);
        } finally {
            $tenancy->clear();
        }
        $this->assertNull($tenancy->tenant());
        $this->assertSame(0, OrderEvent::query()->count());
    }

    public function test_job_ignores_a_missing_order(): void
    {
        (new ProcessOrderJob(999999, 'order.created'))->handle();

        $this->assertDatabaseCount('order_events', 0);
    }
}
