<?php

use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\PedidoController;
use Illuminate\Support\Facades\Route;

Route::get('/v1/health', HealthController::class);

Route::middleware('api.token')->prefix('v1')->group(function (): void {
    Route::post('/pedidos', [PedidoController::class, 'store']);
    Route::get('/pedidos/{order}', [PedidoController::class, 'show']);
    Route::put('/pedidos/{order}/estado', [PedidoController::class, 'updateStatus']);
});
