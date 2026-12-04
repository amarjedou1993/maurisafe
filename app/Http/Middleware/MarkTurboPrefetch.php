<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turbo fetches a page while the pointer rests on its link, and marks that request
 * "X-Sec-Purpose: prefetch" (browsers would add Sec-Purpose themselves, but a script's
 * fetch cannot set that header). This copies it to Sec-Purpose, so Laravel treats it like
 * any browser prefetch: the session does not remember it as "the previous page" (which
 * redirect()->back() uses), and routes marked no.preload refuse it.
 * Runs before everything else (bootstrap/app.php, prepended).
 */
class MarkTurboPrefetch
{
    public function handle(Request $request, Closure $next): Response
    {
        $turbo = strtolower((string) $request->headers->get('X-Sec-Purpose', ''));

        if (str_contains($turbo, 'prefetch') && ! $request->headers->has('Sec-Purpose')) {
            $request->headers->set('Sec-Purpose', 'prefetch');
        }

        return $next($request);
    }
}
