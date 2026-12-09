<?php

use App\Http\Controllers\PublicMenuController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/tenants/{tenantSlug}/branches/{branchSlug}/menu', PublicMenuController::class);

Route::get('/v1/health', fn () => response()->json([
    'status' => 'up',
    'service' => config('service.name'),
    'version' => config('service.version'),
]));
