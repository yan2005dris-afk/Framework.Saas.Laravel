<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Genera datos sintéticos coherentes para probar la interfaz del restaurante.
 *
 * Idempotente por tenant: productos/clientes/mesas se reutilizan y los
 * pedidos/reservas solo se crean si el tenant aún no tiene.
 * Cada tenant se siembra fijando el contexto con TenantManager::setTenant().
 */
class SyntheticDemoSeeder extends Seeder
{
    /** @var list<array{name: string, price: float, description: string}> */
    private const MENU = [
        ['name' => 'Ceviche clásico', 'price' => 32.00, 'description' => 'Pescado fresco, limón, ají y camote.'],
        ['name' => 'Lomo saltado', 'price' => 38.00, 'description' => 'Lomo fino, papas y arroz.'],
        ['name' => 'Arroz con mariscos', 'price' => 34.00, 'description' => 'Arroz, mariscos y ají panca.'],
        ['name' => 'Anticuchos', 'price' => 26.00, 'description' => 'Corazón de res marinado con papas doradas.'],
        ['name' => 'Causa limeña', 'price' => 22.00, 'description' => 'Papa amarilla con pollo y palta.'],
        ['name' => 'Pollo a la brasa 1/4', 'price' => 28.00, 'description' => 'Con papas fritas y ensalada.'],
        ['name' => 'Pizza margherita', 'price' => 30.00, 'description' => 'Masa artesanal, tomate y albahaca.'],
        ['name' => 'Pasta carbonara', 'price' => 27.00, 'description' => 'Panceta, huevo y parmesano.'],
        ['name' => 'Ensalada fresca', 'price' => 16.00, 'description' => 'Mix de verdes con vinagreta cítrica.'],
        ['name' => 'Chicha morada', 'price' => 8.00, 'description' => 'Jarra personal de chicha morada.'],
        ['name' => 'Pisco sour', 'price' => 18.00, 'description' => 'Pisco, limón y jarabe.'],
        ['name' => 'Suspiro limeño', 'price' => 14.00, 'description' => 'Postre tradicional peruano.'],
    ];

    public function run(): void
    {
        $tenancy = app(TenantManager::class);

        foreach ($this->tenants() as $tenant) {
            $tenancy->setTenant($tenant);

            try {
                $this->seedTenant($tenant);
            } finally {
                $tenancy->clear();
            }
        }
    }

    /** @return Collection<int, Tenant> */
    private function tenants(): Collection
    {
        $restaurants = [
            ['name' => 'La Trattoria', 'slug' => 'trattoria'],
            ['name' => 'Sushi Zen', 'slug' => 'sushi-zen'],
            ['name' => 'Café del Parque', 'slug' => 'cafe-parque'],
        ];

        foreach ($restaurants as $restaurant) {
            Tenant::firstOrCreate(['slug' => $restaurant['slug']], ['name' => $restaurant['name']]);
        }

        return Tenant::query()->orderBy('id')->get();
    }

    private function seedTenant(Tenant $tenant): void
    {
        $this->seedStaff($tenant);

        $products = Product::count() > 0 ? Product::all() : $this->seedProducts();
        $customers = Customer::count() > 0 ? Customer::all() : $this->seedCustomers();
        $tables = $this->seedTables();

        if (Order::count() === 0) {
            $this->seedOrders($products, $customers);
        }

        if (Reservation::count() === 0) {
            $this->seedReservations($tables);
        }
    }

    private function seedStaff(Tenant $tenant): void
    {
        $staff = [
            ['role' => User::ROLE_OWNER, 'name' => 'Owner'],
            ['role' => User::ROLE_CASHIER, 'name' => 'Cajero'],
            ['role' => User::ROLE_KITCHEN, 'name' => 'Cocina'],
        ];

        foreach ($staff as $member) {
            User::updateOrCreate(
                ['email' => "{$member['role']}@{$tenant->slug}.test"],
                [
                    'name' => "{$member['name']} {$tenant->name}",
                    'password' => Hash::make('password'),
                    'tenant_id' => $tenant->id,
                    'role' => $member['role'],
                ],
            );
        }
    }

    /** @return Collection<int, Product> */
    private function seedProducts(): Collection
    {
        return collect(self::MENU)->map(fn (array $item) => Product::create([
            'name' => $item['name'],
            'description' => $item['description'],
            'price' => $item['price'],
            'stock' => fake()->numberBetween(15, 120),
            'is_active' => true,
        ]));
    }

    /** @return Collection<int, Customer> */
    private function seedCustomers(): Collection
    {
        return collect(range(1, 12))->map(fn () => Customer::create([
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('+51 9## ### ###'),
        ]));
    }

    /** @return Collection<int, DiningTable> */
    private function seedTables(): Collection
    {
        $capacities = [2, 2, 4, 4, 4, 6, 6, 8];

        return collect($capacities)->map(
            fn (int $capacity, int $index) => DiningTable::firstOrCreate(
                ['code' => 'M'.($index + 1)],
                ['capacity' => $capacity, 'is_active' => true],
            )
        );
    }

    private function seedOrders(Collection $products, Collection $customers): void
    {
        $statuses = [
            'pending', 'pending', 'preparing', 'preparing', 'ready',
            'completed', 'completed', 'completed', 'completed', 'cancelled',
        ];

        for ($i = 0; $i < 30; $i++) {
            $status = $statuses[array_rand($statuses)];
            $createdAt = CarbonImmutable::now()->subDays(rand(0, 20))->subMinutes(rand(0, 600));

            $lines = collect();
            $totalCents = 0;

            foreach ($products->random(rand(1, 4))->unique('id') as $product) {
                $quantity = rand(1, 3);
                $unitCents = (int) round((float) $product->price * 100);
                $subtotalCents = $unitCents * $quantity;
                $totalCents += $subtotalCents;

                $lines->push([
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $this->fromCents($unitCents),
                    'subtotal' => $this->fromCents($subtotalCents),
                ]);
            }

            $order = Order::unguarded(fn () => Order::create([
                'customer_id' => $customers->random()->id,
                'status' => $status,
                'total' => $this->fromCents($totalCents),
                'inventory_reserved' => $status !== 'cancelled',
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]));

            $order->items()->createMany($lines->all());
        }
    }

    private function seedReservations(Collection $tables): void
    {
        $statuses = [
            Reservation::STATUS_PENDING,
            Reservation::STATUS_CONFIRMED,
            Reservation::STATUS_CONFIRMED,
            Reservation::STATUS_COMPLETED,
            Reservation::STATUS_CANCELLED,
        ];

        for ($i = 0; $i < 14; $i++) {
            $table = $tables[$i % $tables->count()];
            $startsAt = CarbonImmutable::now()->addDays($i - 4)->setTime(19, 0);

            Reservation::create([
                'dining_table_id' => $table->id,
                'customer_name' => fake()->name(),
                'customer_phone' => fake()->numerify('+51 9## ### ###'),
                'customer_email' => fake()->optional()->safeEmail(),
                'party_size' => rand(1, $table->capacity),
                'starts_at' => $startsAt,
                'ends_at' => $startsAt->addMinutes(90),
                'status' => $statuses[array_rand($statuses)],
            ]);
        }
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }
}
