<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Second guard for instant page changes (README "Instant page changes").
 * Pages that act just by being opened (mark a message read, log a paper view, switch
 * language) must only run when someone really opens them. Maurisafe.js never fetches
 * them early (config maurisafe.no_preload); this refuses any request that still arrives
 * marked "Sec-Purpose: prefetch" (browsers) or "X-Sec-Purpose: prefetch" (Turbo).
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
        $purpose = strtolower(implode(' ', array_filter([
            $request->headers->get('Sec-Purpose'),
            $request->headers->get('Purpose'),
            $request->headers->get('X-Sec-Purpose'),
        ])));

        return str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender');
    }
}
