<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Tenant;
use App\Models\User;
use App\Tenancy\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_review_and_progress_a_reservation(): void
    {
        [$tenant, $owner] = $this->makeTenant();
        $reservation = $this->makeReservation($tenant);

        $this->actingAs($owner)->get('http://acme.localhost/reservations/manage')
            ->assertOk()
            ->assertSee('Guest Customer')
            ->assertSee('Only Table')
            ->assertSee('reservation-mobile-list', false);

        $this->actingAs($owner)->patch("http://acme.localhost/reservations/{$reservation->id}/status", [
            'status' => Reservation::STATUS_CONFIRMED,
        ])->assertRedirect(route('reservations.index'));
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => Reservation::STATUS_CONFIRMED]);

        $this->patch("http://acme.localhost/reservations/{$reservation->id}/status", [
            'status' => Reservation::STATUS_COMPLETED,
        ])->assertRedirect(route('reservations.index'));
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => Reservation::STATUS_COMPLETED]);

        $this->followingRedirects()->from('http://acme.localhost/reservations/manage')
            ->patch("http://acme.localhost/reservations/{$reservation->id}/status", [
                'status' => Reservation::STATUS_CANCELLED,
            ])
            ->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('Refresh the page to review available actions.');
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => Reservation::STATUS_COMPLETED]);
    }

    public function test_cashiers_can_manage_but_kitchen_staff_cannot(): void
    {
        [$tenant] = $this->makeTenant();
        $reservation = $this->makeReservation($tenant);
        $cashier = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_CASHIER]);
        $kitchen = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_KITCHEN]);

        $this->actingAs($cashier)->get('http://acme.localhost/reservations/manage')->assertOk();
        $this->patch("http://acme.localhost/reservations/{$reservation->id}/status", [
            'status' => Reservation::STATUS_CANCELLED,
        ])->assertRedirect(route('reservations.index'));

        $this->actingAs($kitchen)->get('http://acme.localhost/reservations/manage')->assertForbidden();
        $this->patch("http://acme.localhost/reservations/{$reservation->id}/status", [
            'status' => Reservation::STATUS_CONFIRMED,
        ])->assertForbidden();
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => Reservation::STATUS_CANCELLED]);
    }

    public function test_tenant_users_cannot_view_or_change_another_tenants_reservation(): void
    {
        [$tenant, $owner] = $this->makeTenant();
        $foreign = Tenant::create(['name' => 'Foreign', 'slug' => 'foreign']);
        app(TenantManager::class)->setTenant($foreign);
        $reservation = $this->makeReservation($foreign);
        app(TenantManager::class)->setTenant($tenant);

        $this->actingAs($owner)->get('http://acme.localhost/reservations/manage')
            ->assertOk()
            ->assertDontSee('Foreign Guest');
        $this->patch("http://acme.localhost/reservations/{$reservation->id}/status", [
            'status' => Reservation::STATUS_CONFIRMED,
        ])->assertNotFound();
        $this->assertDatabaseHas('reservations', ['id' => $reservation->id, 'status' => Reservation::STATUS_PENDING]);
    }

    /** @return array{Tenant,User} */
    private function makeTenant(): array
    {
        $tenant = Tenant::create(['name' => 'Acme', 'slug' => 'acme']);
        app(TenantManager::class)->setTenant($tenant);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => User::ROLE_OWNER]);

        return [$tenant, $owner];
    }

    private function makeReservation(Tenant $tenant): Reservation
    {
        $table = $tenant->diningTables()->create(['code' => 'Only Table', 'capacity' => 4]);

        return $tenant->reservations()->create([
            'dining_table_id' => $table->id,
            'customer_name' => $tenant->slug === 'foreign' ? 'Foreign Guest' : 'Guest Customer',
            'customer_phone' => '555-0100',
            'party_size' => 2,
            'starts_at' => CarbonImmutable::now()->addDays(2)->setTime(18, 0),
            'ends_at' => CarbonImmutable::now()->addDays(2)->setTime(19, 30),
            'status' => Reservation::STATUS_PENDING,
        ]);
    }
}
