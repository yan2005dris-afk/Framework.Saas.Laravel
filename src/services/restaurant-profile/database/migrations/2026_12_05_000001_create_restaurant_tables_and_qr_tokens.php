<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->unique(['id', 'tenant_id'], 'branches_id_tenant_unique');
        });

        Schema::create('restaurant_tables', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id');
            $table->foreignId('branch_id');
            $table->string('name', 80);
            $table->unsignedSmallInteger('seats');
            $table->boolean('is_active')->default(true);
            $table->timestampsTz();

            $table->foreign(['branch_id', 'tenant_id'], 'restaurant_tables_branch_tenant_fk')
                ->references(['id', 'tenant_id'])->on('branches')->cascadeOnDelete();
            $table->unique(['branch_id', 'name'], 'restaurant_tables_branch_name_unique');
            $table->unique(['id', 'branch_id', 'tenant_id'], 'restaurant_tables_scope_unique');
        });

        Schema::create('table_qr_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('tenant_id');
            $table->foreignId('branch_id');
            $table->foreignId('table_id');
            $table->char('token_hash', 64)->unique();
            $table->uuid('issued_by')->nullable();
            $table->uuid('revoked_by')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('revoked_at')->nullable();
            $table->timestampsTz();

            $table->foreign(['table_id', 'branch_id', 'tenant_id'], 'table_qr_tokens_table_scope_fk')
                ->references(['id', 'branch_id', 'tenant_id'])->on('restaurant_tables')->cascadeOnDelete();
            $table->index(['table_id', 'revoked_at', 'expires_at'], 'table_qr_tokens_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('table_qr_tokens');
        Schema::dropIfExists('restaurant_tables');
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropUnique('branches_id_tenant_unique');
        });
    }
};
