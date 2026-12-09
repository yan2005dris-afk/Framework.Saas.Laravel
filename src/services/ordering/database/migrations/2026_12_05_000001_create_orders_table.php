<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('branch_id')->nullable();
            $table->uuid('customer_id')->nullable();
            $table->string('fulfillment', 24);
            $table->string('status', 32)->default('pending_inventory');
            $table->char('currency', 3);
            $table->decimal('subtotal', 12, 2);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('idempotency_key', 128);
            $table->char('request_hash', 64);
            $table->timestampsTz();

            $table->unique(['tenant_id', 'idempotency_key'], 'orders_tenant_idempotency_unique');
            $table->index(['tenant_id', 'created_at'], 'orders_tenant_created_idx');
            $table->index(['tenant_id', 'status', 'created_at'], 'orders_tenant_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
