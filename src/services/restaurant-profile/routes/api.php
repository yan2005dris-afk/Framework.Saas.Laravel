<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RestaurantProfileController;

Route::get('/v1/health', fn () => response()->json([
    'status' => 'up',
    'service' => config('service.name'),
    'version' => config('service.version'),
]));

Route::get('/v1/tenants/{tenantSlug}/branches/{branchSlug}', [RestaurantProfileController::class, 'show']);
Route::get('/v1/tenants/{tenantSlug}', [RestaurantProfileController::class, 'showTenant']);
