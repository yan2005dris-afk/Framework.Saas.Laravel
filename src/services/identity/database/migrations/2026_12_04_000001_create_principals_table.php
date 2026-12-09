<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('principals', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id')->comment('Opaque reference from Profile; no cross-service foreign key.');
            $table->string('actor_type', 16);
            $table->string('email', 254);
            $table->string('credential_hash');
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'actor_type', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('principals');
    }
};
