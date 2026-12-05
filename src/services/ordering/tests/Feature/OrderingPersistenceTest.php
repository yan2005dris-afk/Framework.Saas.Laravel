<?php

namespace Tests\Feature;

use App\Messaging\Outbox\OutboxWriter;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use stdClass;
use Tests\TestCase;

final class OrderingPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_persists_tenant_scoped_idempotency_and_immutable_line_snapshot(): void
    {
        $tenantId = (string) Str::uuid();
        $order = Order::query()->create([
            'tenant_id' => $tenantId,
            'branch_id' => (string) Str::uuid(),
            'customer_id' => (string) Str::uuid(),
            'fulfillment' => 'dine_in',
            'status' => 'pending_inventory',
            'currency' => 'USD',
            'subtotal' => '12.50',
            'delivery_fee' => '0.00',
            'total' => '12.50',
            'idempotency_key' => 'checkout-123',
            'request_hash' => hash('sha256', 'same request'),
        ]);

        $order->items()->create([
            'product_id' => (string) Str::uuid(),
            'product_snapshot' => ['name' => 'Locro', 'variant' => 'Grande', 'modifiers' => ['extra queso']],
            'quantity' => 2,
            'unit_price' => '6.25',
            'line_total' => '12.50',
        ]);

        $loaded = Order::query()->with('items')->findOrFail($order->id);
        self::assertSame($tenantId, $loaded->tenant_id);
        self::assertSame('checkout-123', $loaded->idempotency_key);
        self::assertSame('12.50', $loaded->items->sole()->line_total);
        self::assertSame('Locro', $loaded->items->sole()->product_snapshot['name']);
        self::assertSame(['extra queso'], $loaded->items->sole()->product_snapshot['modifiers']);

        $this->expectException(LogicException::class);
        $loaded->items->sole()->update(['product_snapshot' => ['name' => 'Changed']]);
    }

    public function test_idempotency_key_is_unique_per_tenant_not_globally(): void
    {
        $this->createOrder((string) Str::uuid(), 'same-key');
        $this->createOrder((string) Str::uuid(), 'same-key');

        $this->expectException(QueryException::class);
        $tenantId = (string) Str::uuid();
        $this->createOrder($tenantId, 'duplicate');
        $this->createOrder($tenantId, 'duplicate');
    }

    public function test_outbox_record_rolls_back_with_the_domain_write(): void
    {
        $writer = app(OutboxWriter::class);
        $envelope = $this->validEnvelope();

        try {
            DB::transaction(function () use ($writer, $envelope): void {
                $this->createOrder((string) Str::uuid(), 'rolled-back');
                $writer->record($envelope);
                throw new RuntimeException('Simulate failure after writing the outbox event.');
            });
        } catch (RuntimeException $exception) {
            self::assertSame('Simulate failure after writing the outbox event.', $exception->getMessage());
            self::assertDatabaseCount('outbox_messages', 0);
            self::assertDatabaseCount('orders', 0);
        }

        DB::transaction(function () use ($writer, $envelope): void {
            $this->createOrder((string) Str::uuid(), 'committed');
            $writer->record($envelope);
        });
        self::assertDatabaseCount('orders', 1);
        self::assertDatabaseCount('outbox_messages', 1);
        self::assertDatabaseHas('outbox_messages', [
            'event_id' => $envelope['event_id'],
            'event_type' => $envelope['type'],
            'aggregate_id' => $envelope['aggregate_id'],
        ]);
    }

    public function test_outbox_rejects_envelopes_that_do_not_match_the_shared_schema(): void
    {
        $this->expectException(InvalidArgumentException::class);

        DB::transaction(fn () => app(OutboxWriter::class)->record([
            'event_id' => (string) Str::uuid(),
            'type' => 'ordering.orderAccepted.v1',
            'aggregate_id' => (string) Str::uuid(),
        ]));
    }

    public function test_outbox_rejects_an_empty_list_as_an_object_payload(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $envelope = $this->validEnvelope();
        $envelope['payload'] = [];

        DB::transaction(fn () => app(OutboxWriter::class)->record($envelope));
    }

    public function test_outbox_preserves_an_empty_object_payload_as_a_json_object(): void
    {
        $envelope = $this->validEnvelope();
        $envelope['payload'] = new stdClass();

        DB::transaction(fn () => app(OutboxWriter::class)->record($envelope));

        $stored = DB::table('outbox_messages')->value('envelope');
        self::assertInstanceOf(stdClass::class, json_decode($stored)->payload);
    }

    private function createOrder(string $tenantId, string $idempotencyKey): Order
    {
        return Order::query()->create([
            'tenant_id' => $tenantId,
            'fulfillment' => 'delivery',
            'status' => 'pending_inventory',
            'currency' => 'USD',
            'subtotal' => '10.00',
            'delivery_fee' => '2.00',
            'total' => '12.00',
            'idempotency_key' => $idempotencyKey,
            'request_hash' => hash('sha256', $idempotencyKey),
        ]);
    }

    private function validEnvelope(): array
    {
        return [
            'event_id' => (string) Str::uuid(),
            'type' => 'ordering.orderAccepted.v1',
            'schema_version' => 1,
            'tenant_id' => (string) Str::uuid(),
            'aggregate_id' => (string) Str::uuid(),
            'occurred_at' => now()->toIso8601String(),
            'correlation_id' => (string) Str::uuid(),
            'causation_id' => (string) Str::uuid(),
            'payload' => ['order_id' => (string) Str::uuid()],
        ];
    }
}
