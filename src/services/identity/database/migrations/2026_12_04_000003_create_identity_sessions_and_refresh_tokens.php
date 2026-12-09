<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('principals', function (Blueprint $table): void {
            $table->unique(['id', 'tenant_id'], 'identity_principal_tenant_unique');
        });

        Schema::create('identity_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('principal_id');
            $table->uuid('tenant_id');
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamps();
            $table->foreign(['principal_id', 'tenant_id'], 'identity_session_principal_tenant_fk')
                ->references(['id', 'tenant_id'])->on('principals')->cascadeOnDelete();
            $table->index(['tenant_id', 'expires_at', 'revoked_at'], 'identity_session_expiry_idx');
        });

        Schema::create('identity_refresh_tokens', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('session_id')->constrained('identity_sessions')->cascadeOnDelete();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
            $table->index(['session_id', 'consumed_at'], 'identity_refresh_session_usage_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('identity_refresh_tokens');
        Schema::dropIfExists('identity_sessions');
        Schema::table('principals', function (Blueprint $table): void {
            $table->dropUnique('identity_principal_tenant_unique');
        });
    }
};
