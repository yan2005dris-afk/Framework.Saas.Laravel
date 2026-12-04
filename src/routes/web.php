<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\TaskController;
use App\Models\Order;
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

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('/staff', [StaffController::class, 'index'])
        ->middleware('can:manageStaff,'.User::class)
        ->name('staff.index');
    Route::post('/staff', [StaffController::class, 'store'])
        ->middleware('can:manageStaff,'.User::class)
        ->name('staff.store');

    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    Route::post('/projects/{project}/tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('/tasks/{task}/toggle', [TaskController::class, 'toggle'])->name('tasks.toggle');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->name('tasks.destroy');

    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::patch('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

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
    Route::post('/orders', [OrderController::class, 'store'])
        ->middleware('can:create,'.Order::class)
        ->name('orders.store');
    Route::get('/orders/{order}', [OrderController::class, 'show'])
        ->middleware('can:view,order')
        ->name('orders.show');
    Route::patch('/orders/{order}/status', [OrderController::class, 'updateStatus'])->name('orders.status');
});

require __DIR__.'/auth.php';
