<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Reservation;
use App\Models\Tenant;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    /** @return Collection<int, DiningTable> */
    public function availableTables(Tenant $tenant, CarbonImmutable $startsAt, CarbonImmutable $endsAt, int $partySize): Collection
    {
        return DiningTable::query()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->where('capacity', '>=', $partySize)
            ->whereDoesntHave('reservations', fn ($query) => $query->blocking()->overlapping($startsAt, $endsAt))
            ->orderBy('capacity')
            ->orderBy('id')
            ->get();
    }

    /** @param array{name:string, phone:string, email:?string} $guest */
    public function reserveForGuest(
        Tenant $tenant,
        CarbonImmutable $startsAt,
        CarbonImmutable $endsAt,
        int $partySize,
        array $guest,
    ): ?Reservation {
        return DB::transaction(function () use ($tenant, $startsAt, $endsAt, $partySize, $guest): ?Reservation {
            // The table row serializes competing reservations; recheck after acquiring the lock.
            $tables = DiningTable::query()
                ->where('tenant_id', $tenant->id)
                ->where('is_active', true)
                ->where('capacity', '>=', $partySize)
                ->orderBy('capacity')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($tables as $table) {
                $overlap = Reservation::query()
                    ->where('tenant_id', $tenant->id)
                    ->where('dining_table_id', $table->id)
                    ->blocking()
                    ->overlapping($startsAt, $endsAt)
                    ->exists();

                if ($overlap) {
                    continue;
                }

                return Reservation::create([
                    'dining_table_id' => $table->id,
                    'customer_name' => $guest['name'],
                    'customer_phone' => $guest['phone'],
                    'customer_email' => $guest['email'],
                    'party_size' => $partySize,
                    'starts_at' => $startsAt,
                    'ends_at' => $endsAt,
                    'status' => Reservation::STATUS_PENDING,
                ]);
            }

            return null;
        });
    }
}
