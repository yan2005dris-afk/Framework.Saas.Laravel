<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('contact_id');
            $table->string('status', 20)->default('pending');
            $table->decimal('total', 18, 2)->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'id']);
            $table->index(['tenant_id', 'status', 'created_at']);
            $table->index(['tenant_id', 'created_at']);
            $table->foreign(['tenant_id', 'contact_id'])
                ->references(['tenant_id', 'id'])->on('contacts')->restrictOnDelete();
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_status_valid CHECK (status IN ('pending', 'confirmed', 'preparing', 'shipped', 'cancelled'))");
            DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_total_nonnegative CHECK (total >= 0)');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
