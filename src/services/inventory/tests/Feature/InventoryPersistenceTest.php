<?php

namespace Tests\Feature;

use App\Models\StockItem;
use App\Models\StockMovement;
use App\Models\InventoryReservation;
use App\Models\InventoryReservationItem;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryPersistenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_stock_sku_is_unique_inside_tenant_branch_scope(): void
    {
        $first = StockItem::query()->create([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
            'on_hand_quantity' => 12,
        ]);

        $sameSkuForOtherTenant = StockItem::query()->create([
            'tenant_id' => 'd1a17fa4-96d2-4f06-b55e-57bf82a6aa00',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
            'on_hand_quantity' => 4,
        ]);

        $this->assertNotSame($first->tenant_id, $sameSkuForOtherTenant->tenant_id);
        $this->assertDatabaseCount('inventory_stock_items', 2);

        try {
            StockItem::query()->create([
                'tenant_id' => $first->tenant_id,
                'branch_id' => $first->branch_id,
                'sku' => $first->sku,
            ]);
            $this->fail('Duplicate SKU in the same tenant/branch scope must be rejected.');
        } catch (QueryException) {
            $this->assertDatabaseCount('inventory_stock_items', 2);
        }
    }

    public function test_stock_balance_cannot_reserve_more_than_on_hand(): void
    {
        $this->expectException(QueryException::class);
        StockItem::query()->create([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
            'on_hand_quantity' => 2,
            'reserved_quantity' => 3,
        ]);
    }

    public function test_stock_movement_cannot_cross_stock_tenant_branch_or_sku(): void
    {
        $stock = StockItem::query()->create([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
        ]);

        $this->expectException(QueryException::class);
        StockMovement::query()->create([
            'stock_item_id' => $stock->id,
            'tenant_id' => 'd1a17fa4-96d2-4f06-b55e-57bf82a6aa00',
            'branch_id' => $stock->branch_id,
            'sku' => $stock->sku,
            'movement_type' => 'adjustment_in',
            'delta' => 1,
            'recorded_at' => now(),
        ]);
    }

    public function test_movement_ledger_is_append_only_and_remains_readable(): void
    {
        $movement = $this->createMovement();

        foreach ([
            'update' => fn () => $movement->update(['reason' => 'rewritten']),
            'delete' => fn () => $movement->delete(),
        ] as $operation => $mutation) {
            try {
                $mutation();
                $this->fail("Ledger {$operation} must be rejected.");
            } catch (QueryException) {
                $this->assertDatabaseHas('inventory_stock_movements', [
                    'id' => $movement->id,
                    'delta' => 1,
                ]);
            }
        }
    }

    public function test_reservation_command_is_idempotent_per_tenant_and_persists_payload_hash(): void
    {
        $reservation = InventoryReservation::query()->create($this->reservationData());
        $otherTenant = InventoryReservation::query()->create($this->reservationData([
            'tenant_id' => 'd1a17fa4-96d2-4f06-b55e-57bf82a6aa00',
        ]));

        $this->assertSame(str_repeat('a', 64), $reservation->command_hash);
        $this->assertNotSame($reservation->tenant_id, $otherTenant->tenant_id);
        $this->assertDatabaseCount('inventory_reservations', 2);

        $this->expectException(QueryException::class);
        InventoryReservation::query()->create($this->reservationData([
            'command_hash' => str_repeat('b', 64),
        ]));
    }

    public function test_reservation_item_cannot_cross_tenant_or_branch_scope(): void
    {
        $stock = StockItem::query()->create([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
        ]);
        $reservation = InventoryReservation::query()->create($this->reservationData([
            'branch_id' => 'c3c50125-8377-41a4-8b2e-95957c70c90a',
        ]));

        $this->expectException(QueryException::class);
        InventoryReservationItem::query()->create([
            'reservation_id' => $reservation->id,
            'stock_item_id' => $stock->id,
            'tenant_id' => $stock->tenant_id,
            'branch_id' => $stock->branch_id,
            'sku' => $stock->sku,
            'quantity' => 1,
        ]);
    }

    public function test_reservation_item_quantity_must_be_positive_in_database(): void
    {
        $stock = StockItem::query()->create([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
        ]);
        $reservation = InventoryReservation::query()->create($this->reservationData());

        $this->expectException(QueryException::class);
        InventoryReservationItem::query()->create([
            'reservation_id' => $reservation->id,
            'stock_item_id' => $stock->id,
            'tenant_id' => $stock->tenant_id,
            'branch_id' => $stock->branch_id,
            'sku' => $stock->sku,
            'quantity' => 0,
        ]);
    }

    private function reservationData(array $overrides = []): array
    {
        return array_merge([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'command_id' => '39619a8a-5cbe-48db-83e0-46e9c9603172',
            'command_hash' => str_repeat('a', 64),
            'order_id' => 'd43d4779-6812-4672-805d-73c8a5f91533',
            'expires_at' => now()->addMinutes(15),
        ], $overrides);
    }

    private function createMovement(): StockMovement
    {
        $stock = StockItem::query()->create([
            'tenant_id' => '6cc488bd-2b57-4646-aa08-9a22fbde70c4',
            'branch_id' => '6bff3b87-fda6-4c0d-b61a-52c805dfd00f',
            'sku' => 'COFFEE-12OZ',
        ]);

        return StockMovement::query()->create([
            'stock_item_id' => $stock->id,
            'tenant_id' => $stock->tenant_id,
            'branch_id' => $stock->branch_id,
            'sku' => $stock->sku,
            'movement_type' => 'adjustment_in',
            'delta' => 1,
            'recorded_at' => now(),
        ]);
    }
}
