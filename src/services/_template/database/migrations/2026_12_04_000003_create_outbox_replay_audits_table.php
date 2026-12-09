<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outbox_replay_audits', function (Blueprint $table): void {
            $table->id();
            $table->string('event_id')->index();
            $table->string('actor_id');
            $table->text('reason');
            $table->timestamp('requested_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outbox_replay_audits');
    }
};
