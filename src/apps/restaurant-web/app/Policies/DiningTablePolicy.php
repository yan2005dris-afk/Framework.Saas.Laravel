<?php

namespace App\Policies;

use App\Models\DiningTable;
use App\Models\User;
use App\Tenancy\TenantManager;

class DiningTablePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->ownerOfCurrentTenant($user);
    }

    public function create(User $user): bool
    {
        return $this->ownerOfCurrentTenant($user);
    }

    private function ownerOfCurrentTenant(User $user): bool
    {
        $tenantId = app(TenantManager::class)->id();

        return $tenantId !== null
            && $user->tenant_id === $tenantId
            && $user->hasRole(User::ROLE_OWNER);
    }
}
