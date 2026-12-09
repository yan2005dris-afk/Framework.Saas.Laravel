<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withProviders([
        ...\Illuminate\Support\ServiceProvider::defaultProviders()->toArray(),
        App\Providers\IdentityServiceProvider::class,
    ])
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(static function (Middleware $middleware): void {})
    ->withExceptions(static function (Exceptions $exceptions): void {
        $exceptions->render(static function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->is('api/v1/auth/*')) {
                return null;
            }

            $retryAfter = max(1, (int) ($exception->getHeaders()['Retry-After'] ?? 1));
            return response()->json([
                'type' => 'about:blank',
                'title' => 'Too many requests',
                'status' => 429,
                'detail' => 'The request limit was exceeded.',
                'instance' => '/'.$request->path(),
                'code' => 'rate_limited',
            ], 429)->header('Content-Type', 'application/problem+json')->header('Retry-After', (string) $retryAfter);
        });
    })
    ->create();
