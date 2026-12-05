<?php

use App\Http\Middleware\IdentityAccessToken;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders(\Illuminate\Support\ServiceProvider::defaultProviders()->toArray())
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(static function (Middleware $middleware): void {
        $middleware->alias(['identity' => IdentityAccessToken::class]);
    })
    ->withExceptions(static function (Exceptions $exceptions): void {})
    ->create();
