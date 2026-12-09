<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;

class RestaurantProfileController
{
    public function showTenant(string $tenantSlug): JsonResponse
    {
        $tenant = Tenant::query()
            ->where('slug', $tenantSlug)
            ->firstOrFail();

        return response()->json([
            'tenant' => ['id' => $tenant->public_id, 'name' => $tenant->name, 'slug' => $tenant->slug],
            'country' => $tenant->country_code,
            'timezone' => $tenant->timezone,
            'currency' => $tenant->currency,
            'locale' => $tenant->locale,
        ]);
    }

    public function show(string $tenantSlug, string $branchSlug): JsonResponse
    {
        $branch = Branch::query()
            ->where('slug', $branchSlug)
            ->whereHas('tenant', fn ($query) => $query->where('slug', $tenantSlug))
            ->with('tenant:id,public_id,name,slug,country_code,timezone,currency,locale')
            ->firstOrFail();

        return response()->json([
            'tenant' => ['id' => $branch->tenant->public_id, 'name' => $branch->tenant->name, 'slug' => $branch->tenant->slug],
            'branch' => ['id' => $branch->public_id, 'name' => $branch->name, 'slug' => $branch->slug],
            'country' => $branch->country_code ?? $branch->tenant->country_code,
            'timezone' => $branch->timezone ?? $branch->tenant->timezone,
            'currency' => $branch->currency ?? $branch->tenant->currency,
            'locale' => $branch->locale ?? $branch->tenant->locale,
        ]);
    }
}
