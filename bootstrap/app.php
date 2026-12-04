<?php

use App\Http\Middleware\DemoGate;
use App\Http\Middleware\EnsureActiveStaff;
use App\Http\Middleware\EnsureStaffArea;
use App\Http\Middleware\MarkTurboPrefetch;
use App\Http\Middleware\RefusePreload;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\SiteLocale;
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
        $middleware->prepend(MarkTurboPrefetch::class);

        $middleware->web(append: [
            SetLocale::class,
            SecurityHeaders::class,
            // Private preview only (MAURISAFE_DEMO): password page + noindex. Off on the real site.
            DemoGate::class,
        ]);

        $middleware->alias([
            'staff.active' => EnsureActiveStaff::class,
            'staff.area' => EnsureStaffArea::class,
            'site.locale' => SiteLocale::class,
            'no.preload' => RefusePreload::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => route($request->user()->homeRoute()));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
