<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('product_categories', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id')->index();
            $table->string('name');
            $table->unsignedSmallInteger('position')->default(0);
            $table->boolean('available')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'name']);
            $table->unique(['tenant_id', 'branch_id', 'id']);
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id')->index();
            $table->uuid('category_id')->nullable();
            $table->string('name');
            $table->boolean('available')->default(false);
            $table->timestamps();
            $table->index(['tenant_id', 'branch_id', 'available']);
            $table->unique(['tenant_id', 'branch_id', 'id']);
            $table->foreign(['tenant_id', 'branch_id', 'category_id'])
                ->references(['tenant_id', 'branch_id', 'id'])
                ->on('product_categories')
                ->restrictOnDelete();
        });

        Schema::create('product_variants', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id')->index();
            $table->uuid('product_id');
            $table->string('name');
            $table->string('sku', 100);
            $table->decimal('price', 19, 4);
            $table->char('currency', 3);
            $table->boolean('available')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'sku']);
            $table->index(['tenant_id', 'branch_id', 'available']);
            $table->foreign(['tenant_id', 'branch_id', 'product_id'])
                ->references(['tenant_id', 'branch_id', 'id'])
                ->on('products')
                ->cascadeOnDelete();
        });

        Schema::create('product_modifiers', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->index();
            $table->uuid('branch_id')->index();
            $table->uuid('product_id');
            $table->string('name');
            $table->decimal('price_delta', 19, 4);
            $table->char('currency', 3);
            $table->timestamps();
            $table->foreign(['tenant_id', 'branch_id', 'product_id'])
                ->references(['tenant_id', 'branch_id', 'id'])
                ->on('products')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_modifiers');
        Schema::dropIfExists('product_variants');
        Schema::dropIfExists('products');
        Schema::dropIfExists('product_categories');
    }
};
