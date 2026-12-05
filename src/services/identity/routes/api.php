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

Route::get('/v1/health', fn () => response()->json([
    'status' => 'up',
    'service' => config('service.name'),
    'version' => config('service.version'),
]));

Route::post('/v1/auth/customers/register', [App\Http\Controllers\AuthController::class, 'registerCustomer'])->middleware('throttle:identity-register');
Route::post('/v1/auth/customers/login', [App\Http\Controllers\AuthController::class, 'loginCustomer'])->middleware('throttle:identity-login');
