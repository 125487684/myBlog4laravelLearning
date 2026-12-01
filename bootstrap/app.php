<?php

use App\Http\Middleware\NormalizeEmail;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // 全局栈：排在 TrimStrings 之后，先去空白再小写
        $middleware->append(NormalizeEmail::class);

        $middleware->web(append: [
            SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TooManyRequestsHttpException $e, Request $request) {
            if ($request->routeIs('login.store')) {
                return back()->withErrors([
                    'email' => __('Too many login attempts. Please try again in :seconds seconds', [
                        'seconds' => $e->getHeaders()['Retry-After'] ?? 60,
                    ]),
                ]);
            }
        });
    })->create();
