<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Second guard for instant page changes (partials/speculation-rules.blade.php).
 * Pages that act just by being opened (mark a message read, log a paper view, switch
 * language) must only run when someone really opens them. Browsers mark a request made
 * ahead of a click with "Sec-Purpose: prefetch" (or "prefetch;prerender"); this refuses
 * it, so the browser drops the early copy and loads the page normally on the click.
 * Use as ->middleware('no.preload').
 */
class RefusePreload
{
    public function handle(Request $request, Closure $next): Response
    {
        if (self::isPreload($request)) {
            return response('', 503, ['Cache-Control' => 'no-store', 'Retry-After' => '0']);
        }

        return $next($request);
    }

    public static function isPreload(Request $request): bool
    {
        $purpose = strtolower((string) ($request->headers->get('Sec-Purpose') ?? $request->headers->get('Purpose', '')));

        return str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender');
    }
}
