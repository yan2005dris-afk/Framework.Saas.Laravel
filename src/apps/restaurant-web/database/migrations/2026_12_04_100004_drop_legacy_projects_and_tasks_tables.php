<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('tasks');
        Schema::dropIfExists('projects');
    }

    public function down(): void
    {
        throw new RuntimeException('Projects and tasks data was deleted by this migration and cannot be restored.');
    }
};
