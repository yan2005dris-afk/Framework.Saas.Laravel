<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use Illuminate\Http\JsonResponse;

class RestaurantProfileController
{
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
