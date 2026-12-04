<?php

namespace App\Http\Middleware;

use App\Support\Demo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Private preview (live demo). Off unless MAURISAFE_DEMO=true.
 *
 * - Every page says "noindex, nofollow", so search engines never list the preview.
 * - With MAURISAFE_DEMO_PASSWORD set, a visitor sees a branded "private preview" page and
 *   types the password once; the browser is then let in for 30 days (encrypted cookie,
 *   changing the password locks everyone out again). Staff sign-in still applies after it.
 */
class DemoGate
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Demo::enabled()) {
            return $next($request);
        }

        $response = Demo::gated() && ! $request->is('preview', 'lang/*') && ! hash_equals(Demo::pass(), (string) $request->cookie(Demo::COOKIE))
            ? response()->view('demo.gate', ['to' => $request->getRequestUri()], 401)
            : $next($request);

        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
