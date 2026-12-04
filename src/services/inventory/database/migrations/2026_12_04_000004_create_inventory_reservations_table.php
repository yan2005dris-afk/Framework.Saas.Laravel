<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_reservations', function (Blueprint $table): void {
            $table->id();
            $table->uuid('tenant_id');
            $table->uuid('branch_id');
            $table->uuid('command_id');
            $table->char('command_hash', 64);
            $table->uuid('order_id');
            $table->string('status', 24)->default('accepted');
            $table->timestamp('expires_at');
            $table->timestamps();
            $table->unique(['tenant_id', 'command_id'], 'inventory_reservation_command_unique');
            $table->unique(['id', 'tenant_id', 'branch_id'], 'inventory_reservation_scope_unique');
            $table->index(['tenant_id', 'branch_id', 'status', 'expires_at'], 'inventory_reservation_expiry_idx');
        });

        Schema::create('inventory_reservation_items', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('reservation_id');
            $table->unsignedBigInteger('stock_item_id');
            $table->uuid('tenant_id');
            $table->uuid('branch_id');
            $table->string('sku', 100);
            $table->unsignedBigInteger('quantity');
            $table->foreign(['reservation_id', 'tenant_id', 'branch_id'], 'inventory_reservation_item_scope_fk')
                ->references(['id', 'tenant_id', 'branch_id'])->on('inventory_reservations')->cascadeOnDelete();
            $table->foreign(['stock_item_id', 'tenant_id', 'branch_id', 'sku'], 'inventory_reservation_stock_scope_fk')
                ->references(['id', 'tenant_id', 'branch_id', 'sku'])->on('inventory_stock_items')->restrictOnDelete();
            $table->unique(['reservation_id', 'sku'], 'inventory_reservation_item_sku_unique');
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE inventory_reservation_items ADD CONSTRAINT inventory_reservation_quantity_positive CHECK (quantity > 0)');
        } elseif (DB::getDriverName() === 'sqlite') {
            DB::unprepared("CREATE TRIGGER inventory_reservation_quantity_insert BEFORE INSERT ON inventory_reservation_items WHEN NEW.quantity <= 0 BEGIN SELECT RAISE(ABORT, 'reservation quantity must be positive'); END");
            DB::unprepared("CREATE TRIGGER inventory_reservation_quantity_update BEFORE UPDATE OF quantity ON inventory_reservation_items WHEN NEW.quantity <= 0 BEGIN SELECT RAISE(ABORT, 'reservation quantity must be positive'); END");
        } else {
            throw new RuntimeException('Inventory supports PostgreSQL and SQLite schema checks only.');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS inventory_reservation_quantity_update');
            DB::unprepared('DROP TRIGGER IF EXISTS inventory_reservation_quantity_insert');
        }
        Schema::dropIfExists('inventory_reservation_items');
        Schema::dropIfExists('inventory_reservations');
    }
};
