<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->boolean('inventory_reserved')->default(false);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement("UPDATE orders SET inventory_reserved = TRUE WHERE status IN ('confirmed', 'preparing')");
        DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_valid');
        DB::statement("UPDATE orders SET status = 'preparing' WHERE status = 'confirmed'");
        DB::statement("UPDATE orders SET status = 'completed' WHERE status = 'shipped'");
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_valid CHECK (status IN ('pending', 'preparing', 'ready', 'completed', 'cancelled'))");
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE orders DROP CONSTRAINT IF EXISTS orders_status_valid');
            DB::statement("UPDATE orders SET status = 'confirmed' WHERE status = 'preparing'");
            DB::statement("UPDATE orders SET status = 'shipped' WHERE status IN ('ready', 'completed')");
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_valid CHECK (status IN ('pending', 'confirmed', 'preparing', 'shipped', 'cancelled'))");
        }

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn('inventory_reserved');
        });
    }
};