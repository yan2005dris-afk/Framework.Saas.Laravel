<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('principal_scopes', function (Blueprint $table): void {
            $table->id();
            $table->foreignUuid('principal_id')->constrained('principals')->cascadeOnDelete();
            $table->string('scope', 24);
            $table->timestamps();
            $table->unique(['principal_id', 'scope']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('principal_scopes');
    }
};
