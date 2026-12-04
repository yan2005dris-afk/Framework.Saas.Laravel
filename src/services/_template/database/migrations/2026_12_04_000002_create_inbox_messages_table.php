<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('consumer_id');
            $table->string('event_id');
            $table->char('envelope_hash', 64);
            $table->timestamp('processed_at');
            $table->timestamps();
            $table->unique(['consumer_id', 'event_id'], 'inbox_consumer_event_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inbox_messages');
    }
};
