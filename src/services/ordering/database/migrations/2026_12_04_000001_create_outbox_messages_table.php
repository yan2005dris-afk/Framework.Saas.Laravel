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
            $table->index(
                ['published_at', 'dead_lettered_at', 'available_at'],
                'outbox_messages_dispatchable_idx',
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_messages');
    }
};
