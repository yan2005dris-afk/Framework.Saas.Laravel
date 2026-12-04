<?php

namespace Tests\Feature;

use App\Models\StockItem;
use App\Models\StockMovement;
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
