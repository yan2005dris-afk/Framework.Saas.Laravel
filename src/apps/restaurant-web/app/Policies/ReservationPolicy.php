<?php

namespace App\Policies;

use App\Models\Reservation;
use App\Models\User;
use App\Tenancy\TenantManager;

class ReservationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageReservations($user);
    }

    public function updateStatus(User $user, Reservation $reservation): bool
    {
        return $this->canManageReservations($user)
            && $reservation->tenant_id === app(TenantManager::class)->id();
    }

    private function canManageReservations(User $user): bool
    {
        $tenantId = app(TenantManager::class)->id();

        return $tenantId !== null
            && $user->tenant_id === $tenantId
            && $user->hasRole(User::ROLE_OWNER, User::ROLE_CASHIER);
    }
}
