<?php

namespace Database\Seeders;

use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $acme = Tenant::firstOrCreate(['slug' => 'acme'], ['name' => 'Acme Corp']);
        $globex = Tenant::firstOrCreate(['slug' => 'globex'], ['name' => 'Globex']);
        // User::where('email', 'demo@example.com')->update(['tenant_id' => $acme->id]);

        $ana = User::updateOrCreate(
            ['email' => 'ana@acme.test'],
            ['name' => 'Ana (Acme)', 'password' => Hash::make('password'), 'tenant_id' => $acme->id],
        );

        $gil = User::updateOrCreate(
            ['email' => 'gil@globex.test'],
            ['name' => 'Gil (Globex)', 'password' => Hash::make('password'), 'tenant_id' => $globex->id],
        );

        $acme->contacts()->firstOrCreate(
            ['email' => 'carlos@cliente-acme.com'],
            [
                'name' => 'Carlos Mendoza',
                'phone' => '+51 987 654 321',
                'company' => 'Inversiones Norte',
                'notes' => 'Contacto principal para el rediseño web.',
            ],
        );

    }
}
