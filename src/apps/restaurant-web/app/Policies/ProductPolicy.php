<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Tenancy\TenantManager;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function create(User $user): bool
    {
        return $this->canManageCatalog($user);
    }

    public function update(User $user, Product $product): bool
    {
        return $this->canManageCatalog($user)
            && $product->tenant_id === app(TenantManager::class)->id();
    }

    private function canManageCatalog(User $user): bool
    {
        $tenantId = app(TenantManager::class)->id();

        return $tenantId !== null
            && $user->tenant_id === $tenantId
            && $user->hasRole(User::ROLE_OWNER);
    }
}