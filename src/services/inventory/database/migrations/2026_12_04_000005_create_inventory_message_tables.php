<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_messages', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id')->unique();
            $table->string('event_type');
            $table->string('aggregate_id');
            $table->json('envelope');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('available_at')->useCurrent();
            $table->timestamp('locked_until')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamp('dead_lettered_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->index(['published_at', 'dead_lettered_at', 'available_at'], 'outbox_messages_dispatchable_idx');
        });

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
        Schema::dropIfExists('outbox_messages');
    }
};
