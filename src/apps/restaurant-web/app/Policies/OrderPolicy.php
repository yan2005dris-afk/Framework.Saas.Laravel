<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;
use App\Tenancy\TenantManager;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canViewOrders($user);
    }

    public function viewCashierBoard(User $user): bool
    {
        return $this->userHasRoleInCurrentTenant($user, User::ROLE_OWNER, User::ROLE_CASHIER);
    }

    public function viewKitchenBoard(User $user): bool
    {
        return $this->userHasRoleInCurrentTenant($user, User::ROLE_OWNER, User::ROLE_KITCHEN);
    }

    public function view(User $user, Order $order): bool
    {
        return $this->canViewOrders($user)
            && $order->tenant_id === app(TenantManager::class)->id();
    }

    public function create(User $user): bool
    {
        return $this->userHasRoleInCurrentTenant($user, User::ROLE_OWNER, User::ROLE_CASHIER);
    }

    public function updateStatus(User $user, Order $order, string $status): bool
    {
        if (! $this->canViewOrders($user) || $order->tenant_id !== app(TenantManager::class)->id()) {
            return false;
        }

        return $user->hasRole(User::ROLE_OWNER, User::ROLE_CASHIER)
            || ($user->hasRole(User::ROLE_KITCHEN) && in_array($status, ['preparing', 'ready'], true));
    }

    private function canViewOrders(User $user): bool
    {
        return $this->userHasRoleInCurrentTenant($user, User::ROLE_OWNER, User::ROLE_CASHIER, User::ROLE_KITCHEN);
    }

    private function userHasRoleInCurrentTenant(User $user, string ...$roles): bool
    {
        $tenantId = app(TenantManager::class)->id();

        return $tenantId !== null
            && $user->tenant_id === $tenantId
            && $user->hasRole(...$roles);
    }
}