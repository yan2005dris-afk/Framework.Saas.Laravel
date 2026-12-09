<?php

namespace App\Policies;

use App\Models\User;
use App\Tenancy\TenantManager;

class UserPolicy
{
    public function manageStaff(User $user): bool
    {
        $tenantId = app(TenantManager::class)->id();

        return $tenantId !== null
            && $user->tenant_id === $tenantId
            && $user->hasRole(User::ROLE_OWNER);
    }
}