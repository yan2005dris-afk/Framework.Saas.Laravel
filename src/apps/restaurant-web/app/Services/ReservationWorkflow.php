<?php

namespace App\Services;

use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReservationWorkflow
{
    public function transition(Reservation $reservation, string $nextStatus): Reservation
    {
        return DB::transaction(function () use ($reservation, $nextStatus): Reservation {
            $locked = Reservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if (! in_array($nextStatus, $locked->nextStatuses(), true)) {
                throw ValidationException::withMessages([
                    'status' => __('This reservation cannot move from :current to :next. Refresh the page to review available actions.', [
                        'current' => $locked->status,
                        'next' => $nextStatus,
                    ]),
                ]);
            }

            $locked->update(['status' => $nextStatus]);

            return $locked->refresh();
        }, 3);
    }
}
