<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Str;

RateLimiter::for('identity-register', static function (Request $request): array {
    $tenant = Str::isUuid((string) $request->input('tenant_id')) ? strtolower((string) $request->input('tenant_id')) : 'invalid';
    $email = strtolower(trim(substr((string) $request->input('email'), 0, 254)));
    $account = filter_var($email, FILTER_VALIDATE_EMAIL) ? hash('sha256', $email) : 'invalid';

    return [
        Limit::perMinute(60)->by('identity-register-tenant:'.$tenant),
        Limit::perMinute(3)->by('identity-register-account:'.$tenant.':'.$account),
    ];
});

RateLimiter::for('identity-login', static function (Request $request): array {
    $tenant = Str::isUuid((string) $request->input('tenant_id')) ? strtolower((string) $request->input('tenant_id')) : 'invalid';
    $email = strtolower(trim(substr((string) $request->input('email'), 0, 254)));
    $account = filter_var($email, FILTER_VALIDATE_EMAIL) ? hash('sha256', $email) : 'invalid';

    return [
        Limit::perMinute(120)->by('identity-login-tenant:'.$tenant),
        Limit::perMinute(8)->by('identity-login-account:'.$tenant.':'.$account),
    ];
});

RateLimiter::for('identity-refresh', static fn (Request $request): array => [
    Limit::perMinute(600)->by('identity-refresh-global'),
    Limit::perMinute(10)->by('identity-refresh-token:'.hash('sha256', (string) $request->input('refresh_token'))),
]);

RateLimiter::for('identity-logout', static fn (Request $request): array => [
    Limit::perMinute(600)->by('identity-logout-global'),
    Limit::perMinute(30)->by('identity-logout-token:'.hash('sha256', (string) $request->input('refresh_token'))),
]);

Route::get('/v1/health', fn () => response()->json([
    'status' => 'up',
    'service' => config('service.name'),
    'version' => config('service.version'),
]));

Route::post('/v1/auth/customers/register', [App\Http\Controllers\AuthController::class, 'registerCustomer'])->middleware('throttle:identity-register');
Route::post('/v1/auth/customers/login', [App\Http\Controllers\AuthController::class, 'loginCustomer'])->middleware('throttle:identity-login');
Route::post('/v1/auth/staff/login', [App\Http\Controllers\AuthController::class, 'loginStaff'])->middleware('throttle:identity-login');
Route::post('/v1/auth/refresh', [App\Http\Controllers\AuthController::class, 'refresh'])->middleware('throttle:identity-refresh');
Route::post('/v1/auth/logout', [App\Http\Controllers\AuthController::class, 'logout'])->middleware('throttle:identity-logout');
