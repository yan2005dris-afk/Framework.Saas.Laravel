<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration {
    public function up(): void
    {
        foreach (['tenants', 'branches'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'public_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->uuid('public_id')->nullable()->unique();
                });
            }

            DB::table($tableName)
                ->whereNull('public_id')
                ->orderBy('id')
                ->eachById(function (object $record) use ($tableName): void {
                    DB::table($tableName)
                        ->where('id', $record->id)
                        ->update(['public_id' => (string) Str::uuid()]);
                });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement("ALTER TABLE {$tableName} ALTER COLUMN public_id SET NOT NULL");
            }
        }
    }

    public function down(): void
    {
        foreach (['branches', 'tenants'] as $tableName) {
            if (Schema::hasColumn($tableName, 'public_id')) {
                Schema::table($tableName, function (Blueprint $table) use ($tableName): void {
                    $table->dropUnique($tableName.'_public_id_unique');
                    $table->dropColumn('public_id');
                });
            }
        }
    }
};
