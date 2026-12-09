<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\RestaurantProfileController;
use App\Http\Controllers\TableQrController;

Route::get('/v1/health', fn () => response()->json([
    'status' => 'up',
    'service' => config('service.name'),
    'version' => config('service.version'),
]));

Route::get('/v1/tenants/{tenantSlug}/branches/{branchSlug}', [RestaurantProfileController::class, 'show']);
Route::get('/v1/tenants/{tenantSlug}', [RestaurantProfileController::class, 'showTenant']);
Route::post('/v1/qr/resolve', [TableQrController::class, 'resolve'])->middleware('throttle:30,1');
Route::middleware('identity:owner')->group(function (): void {
    Route::get('/v1/tenants/{tenantSlug}/branches/{branchSlug}/tables', [TableQrController::class, 'index']);
    Route::post('/v1/tenants/{tenantSlug}/branches/{branchSlug}/tables', [TableQrController::class, 'store']);
    Route::post('/v1/tables/{tableId}/qr', [TableQrController::class, 'rotate']);
    Route::delete('/v1/tables/{tableId}/qr', [TableQrController::class, 'revoke']);
});
