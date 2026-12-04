<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->char('country_code', 2)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('locale', 16)->nullable();
            $table->timestamps();
        });

        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->char('country_code', 2)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->char('currency', 3)->nullable();
            $table->string('locale', 16)->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'slug']);
            $table->index(['id', 'tenant_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
        Schema::dropIfExists('tenants');
    }
};
