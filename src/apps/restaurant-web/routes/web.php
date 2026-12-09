<?php

use App\Http\Controllers\CustomerSearchController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\StaffController;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Reservation;
use App\Models\User;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', ['tenant' => app(TenantManager::class)->tenant()]);
});

Route::get('/menu', [OrderController::class, 'publicCatalog'])->name('orders.public.catalog');
Route::post('/checkout', [OrderController::class, 'checkout'])
    ->middleware('throttle:20,1')
    ->name('orders.public.checkout');
Route::get('/reservations', [ReservationController::class, 'create'])->name('reservations.public.create');
Route::get('/reservations/availability', [ReservationController::class, 'availability'])
    ->middleware('throttle:30,1')->name('reservations.public.availability');
Route::post('/reservations', [ReservationController::class, 'store'])
    ->middleware('throttle:10,1')->name('reservations.public.store');

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/reservations/tables', [ReservationController::class, 'tables'])
        ->middleware('can:viewAny,'.DiningTable::class)->name('reservations.tables');
    Route::post('/reservations/tables', [ReservationController::class, 'storeTable'])
        ->middleware('can:create,'.DiningTable::class)->name('reservations.tables.store');
    Route::get('/reservations/manage', [ReservationController::class, 'index'])
        ->middleware('can:viewAny,'.Reservation::class)->name('reservations.index');
    Route::patch('/reservations/{reservation}/status', [ReservationController::class, 'updateStatus'])
        ->middleware('can:updateStatus,reservation')->name('reservations.status');

    Route::get('/staff', [StaffController::class, 'index'])
        ->middleware('can:manageStaff,'.User::class)
        ->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])
        ->middleware('can:manageStaff,'.User::class)
        ->name('staff.store');

    Route::get('/products', [ProductController::class, 'index'])
        ->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])
        ->name('products.store');
    Route::patch('/products/{product}', [ProductController::class, 'update'])
        ->name('products.update');

    Route::get('/orders', [OrderController::class, 'index'])
        ->middleware('can:viewAny,'.Order::class)
        ->name('orders.index');
    Route::get('/cashier/orders', [OrderController::class, 'cashierBoard'])
        ->middleware('can:viewCashierBoard,'.Order::class)
        ->name('orders.cashier');
    Route::get('/kitchen/orders', [OrderController::class, 'kitchenBoard'])
        ->middleware('can:viewKitchenBoard,'.Order::class)
        ->name('orders.kitchen');
    Route::get('/orders/create', [OrderController::class, 'create'])
        ->middleware('can:create,'.Order::class)
        ->name('orders.create');
    Route::get('/customers/search', CustomerSearchController::class)
        ->middleware('can:create,'.Order::class)
        ->name('customers.search');
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('can:create,'.Order::class)
        ->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->middleware('can:view,order')
        ->name('orders.show');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
});

require __DIR__.'/auth.php';
