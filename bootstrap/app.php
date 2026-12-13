<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $rawProxies = env('TRUSTED_PROXIES');
        $trustedProxies = null;

        if (is_string($rawProxies)) {
            $trimmed = trim($rawProxies);
            if ($trimmed === '*') {
                $trustedProxies = '*';
            } elseif ($trimmed !== '') {
                $parsed = array_values(array_filter(array_map('trim', explode(',', $trimmed))));
                $trustedProxies = $parsed !== [] ? $parsed : null;
            }
        }

        if ($trustedProxies !== null) {
            $middleware->trustProxies(at: $trustedProxies);
        }

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'staff' => \App\Http\Middleware\StaffMiddleware::class,
            'procurement' => \App\Http\Middleware\ProcurementMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
