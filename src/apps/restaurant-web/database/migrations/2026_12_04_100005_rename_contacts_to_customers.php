<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id', 'contact_id']);
        });

        // Renaming in place keeps customer IDs, tenant IDs, and existing order links intact.
        Schema::rename('contacts', 'customers');
        Schema::table('orders', function (Blueprint $table): void {
            $table->renameColumn('contact_id', 'customer_id');
        });
        Schema::table('customers', function (Blueprint $table): void {
            $table->dropColumn(['company', 'notes']);
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreign(['tenant_id', 'customer_id'])
                ->references(['tenant_id', 'id'])->on('customers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropForeign(['tenant_id', 'customer_id']);
        });

        // The removed CRM fields cannot be recovered; rollback restores them empty.
        Schema::table('customers', function (Blueprint $table): void {
            $table->string('company')->nullable();
            $table->text('notes')->nullable();
        });
        Schema::rename('customers', 'contacts');
        Schema::table('orders', function (Blueprint $table): void {
            $table->renameColumn('customer_id', 'contact_id');
            $table->foreign(['tenant_id', 'contact_id'])
                ->references(['tenant_id', 'id'])->on('contacts')->restrictOnDelete();
        });
    }
};
