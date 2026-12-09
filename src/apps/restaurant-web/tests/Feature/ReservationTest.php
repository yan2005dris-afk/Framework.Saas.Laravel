<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_check_availability_and_request_the_best_fit_table(): void
    {
        [$tenant, $owner] = $this->makeTenant();
        $larger = $tenant->diningTables()->create(['code' => 'Patio 1', 'capacity' => 4]);
        $smaller = $tenant->diningTables()->create(['code' => 'Window 2', 'capacity' => 2]);
        $slot = $this->futureSlot();

        $this->get('http://acme.localhost/reservations/availability?'.http_build_query($slot))
            ->assertOk()
            ->assertSee('A TABLE IS AVAILABLE')
            ->assertSee('Phone')
            ->assertSee('name="customer_phone"', false);

        $this->post('http://acme.localhost/reservations', $slot + [
            'customer_name' => 'Guest Customer',
            'customer_phone' => '555-0110',
            'tenant_id' => Tenant::create(['name' => 'Foreign', 'slug' => 'foreign'])->id,
            'dining_table_id' => $larger->id,
        ])->assertRedirect(route('reservations.public.create'));

        $reservation = Reservation::query()->firstOrFail();
        $this->assertSame($tenant->id, $reservation->tenant_id);
        $this->assertSame($smaller->id, $reservation->dining_table_id);
        $this->assertSame(Reservation::STATUS_PENDING, $reservation->status);
        $this->assertSame('Guest Customer', $reservation->customer_name);
        $this->assertTrue($owner->tenant_id === $tenant->id);
    }

    public function test_availability_excludes_overlaps_but_allows_adjacent_reservations(): void
    {
        [$tenant] = $this->makeTenant();
        $table = $tenant->diningTables()->create(['code' => 'Main 1', 'capacity' => 4]);
        $start = CarbonImmutable::now()->addDays(2)->setTime(17, 0);
        $tenant->reservations()->create([
            'dining_table_id' => $table->id,
            'customer_name' => 'Existing Guest',
            'customer_phone' => '555-0100',
            'party_size' => 2,
            'starts_at' => $start,
            'ends_at' => $start->addMinutes(90),
            'status' => Reservation::STATUS_CONFIRMED,
        ]);

        $overlap = ['date' => $start->toDateString(), 'time' => '18:00', 'duration_minutes' => 60, 'party_size' => 2];
        $this->get('http://acme.localhost/reservations/availability?'.http_build_query($overlap))
            ->assertOk()
            ->assertSee('No tables fit that time');

        $adjacent = array_replace($overlap, ['time' => '18:30']);
        $this->get('http://acme.localhost/reservations/availability?'.http_build_query($adjacent))
            ->assertOk()
            ->assertSee('A TABLE IS AVAILABLE');
    }

    public function test_only_the_current_tenant_owner_can_add_tables(): void
    {
        [$tenant, $owner] = $this->makeTenant();

        $this->actingAs($owner)->post('http://acme.localhost/reservations/tables', [
            'code' => 'Patio 3', 'capacity' => 6,
            'tenant_id' => Tenant::create(['name' => 'Foreign', 'slug' => 'foreign'])->id,
        ])->assertRedirect(route('reservations.tables'));

        $this->assertDatabaseHas('dining_tables', ['tenant_id' => $tenant->id, 'code' => 'Patio 3', 'capacity' => 6]);

        $cashier = User::factory()->create([
            'tenant_id' => $tenant->id,
            'role' => User::ROLE_CASHIER,
        ]);
        $this->actingAs($cashier)->post('http://acme.localhost/reservations/tables', [
            'code' => 'Patio 4', 'capacity' => 4,
        ])->assertForbidden();
    }

    public function test_public_reservations_require_a_tenant_and_a_future_time(): void
    {
        $this->get('http://localhost/reservations')->assertNotFound();

        [$tenant] = $this->makeTenant();
        $table = $tenant->diningTables()->create(['code' => 'Main 1', 'capacity' => 4]);
        $response = $this->from('http://acme.localhost/reservations')
            ->post('http://acme.localhost/reservations', [
                'date' => now()->subDay()->toDateString(), 'time' => '17:00', 'duration_minutes' => 90,
                'party_size' => 2, 'customer_name' => 'Guest', 'customer_phone' => '555-0100',
            ]);

        $response->assertSessionHasErrors('date');
        $this->assertDatabaseCount('reservations', 0);
        $this->assertTrue($table->exists);
    }

    /** @return array{Tenant,User} */
    private function makeTenant(): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        app(TenantManager::class)->setTenant($tenant);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);

        return [$tenant, $owner];
    }

    /** @return array{date:string,time:string,duration_minutes:int,party_size:int} */
    private function futureSlot(): array
    {
        return [
            'date' => now()->addDays(2)->toDateString(),
            'time' => '17:00',
            'duration_minutes' => 90,
            'party_size' => 2,
        ];
    }
}
