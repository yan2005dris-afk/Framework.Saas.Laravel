<?php

namespace App\Providers;

use App\Models\Order;
use App\Models\Product;
use App\Models\DiningTable;
use App\Models\User;
use App\Policies\DiningTablePolicy;
use App\Policies\OrderPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ReservationPolicy;
use App\Models\Reservation;
use App\Policies\UserPolicy;
use App\Tenancy\TenantManager;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(DiningTable::class, DiningTablePolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);

        //
        if (app()->isLocal()) {
            DB::listen(function (QueryExecuted $query) {
                // Log::info($query->sql, [
                //     'bindings' => $query->bindings,
                //     'time_ms'  => $query->time,
                // ]);
                Log::info("[{$query->time}ms] " . $query->toRawSql());
            });
        }
    }
}
