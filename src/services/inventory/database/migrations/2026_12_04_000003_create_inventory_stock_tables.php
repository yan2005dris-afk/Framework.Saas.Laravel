<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_stock_items', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->uuid('branch_id');
            $table->string('sku', 100);
            $table->unsignedBigInteger('on_hand_quantity')->default(0);
            $table->unsignedBigInteger('reserved_quantity')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'sku'], 'inventory_stock_scope_sku_unique');
            $table->unique(['id', 'tenant_id', 'branch_id', 'sku'], 'inventory_stock_item_scope_unique');
            $table->index(['tenant_id', 'branch_id'], 'inventory_stock_scope_idx');
        });

        Schema::create('inventory_stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('stock_item_id');
            $table->uuid('tenant_id');
            $table->uuid('branch_id');
            $table->string('sku', 100);
            $table->string('movement_type', 32);
            $table->bigInteger('delta');
            $table->uuid('command_id')->nullable();
            $table->uuid('actor_id')->nullable();
            $table->string('reason', 200)->nullable();
            $table->timestamp('recorded_at')->useCurrent();
            $table->foreign(['stock_item_id', 'tenant_id', 'branch_id', 'sku'], 'inventory_movement_stock_scope_fk')
                ->references(['id', 'tenant_id', 'branch_id', 'sku'])
                ->on('inventory_stock_items')
                ->restrictOnDelete();
            $table->index(['tenant_id', 'branch_id', 'sku', 'recorded_at'], 'inventory_movement_scope_idx');
            $table->index(['tenant_id', 'command_id'], 'inventory_movement_command_idx');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE inventory_stock_items ADD CONSTRAINT inventory_stock_balance_check CHECK (on_hand_quantity >= 0 AND reserved_quantity >= 0 AND reserved_quantity <= on_hand_quantity)');
            DB::unprepared("CREATE FUNCTION inventory_stock_movements_immutable() RETURNS trigger AS $$ BEGIN RAISE EXCEPTION 'inventory movement ledger is append-only'; RETURN NEW; END; $$ LANGUAGE plpgsql");
            DB::statement('CREATE TRIGGER inventory_stock_movements_immutable BEFORE UPDATE OR DELETE ON inventory_stock_movements FOR EACH ROW EXECUTE FUNCTION inventory_stock_movements_immutable()');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER inventory_stock_balance_insert BEFORE INSERT ON inventory_stock_items WHEN NEW.on_hand_quantity < 0 OR NEW.reserved_quantity < 0 OR NEW.reserved_quantity > NEW.on_hand_quantity BEGIN SELECT RAISE(ABORT, 'invalid stock balance'); END");
            DB::unprepared("CREATE TRIGGER inventory_stock_balance_update BEFORE UPDATE OF on_hand_quantity, reserved_quantity ON inventory_stock_items WHEN NEW.on_hand_quantity < 0 OR NEW.reserved_quantity < 0 OR NEW.reserved_quantity > NEW.on_hand_quantity BEGIN SELECT RAISE(ABORT, 'invalid stock balance'); END");
            DB::unprepared("CREATE TRIGGER inventory_stock_movements_no_update BEFORE UPDATE ON inventory_stock_movements BEGIN SELECT RAISE(ABORT, 'inventory movement ledger is append-only'); END");
            DB::unprepared("CREATE TRIGGER inventory_stock_movements_no_delete BEFORE DELETE ON inventory_stock_movements BEGIN SELECT RAISE(ABORT, 'inventory movement ledger is append-only'); END");
        } else {
            throw new RuntimeException('Inventory supports PostgreSQL and SQLite schema checks only.');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS inventory_stock_movements_no_delete');
            DB::unprepared('DROP TRIGGER IF EXISTS inventory_stock_movements_no_update');
            DB::unprepared('DROP TRIGGER IF EXISTS inventory_stock_balance_update');
            DB::unprepared('DROP TRIGGER IF EXISTS inventory_stock_balance_insert');
        } elseif (DB::getDriverName() === 'pgsql') {
            DB::statement('DROP TRIGGER IF EXISTS inventory_stock_movements_immutable ON inventory_stock_movements');
            DB::statement('DROP FUNCTION IF EXISTS inventory_stock_movements_immutable()');
        }
        Schema::dropIfExists('inventory_stock_movements');
        Schema::dropIfExists('inventory_stock_items');
    }
};
