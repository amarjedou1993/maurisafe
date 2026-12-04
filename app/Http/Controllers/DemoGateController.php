<?php

namespace App\Http\Controllers;

use App\Support\Demo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;

/**
 * The "private preview" password form (see App\Http\Middleware\DemoGate).
 */
class DemoGateController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $to = (string) $request->input('to', '/');
        // Only a path on this site: never "//other.site" or "https://...".
        if (! str_starts_with($to, '/') || str_starts_with($to, '//') || str_starts_with($to, '/\\')) {
            $to = '/';
        }

        if (! Demo::gated()) {
            return redirect($to);
        }

        if (! hash_equals((string) config('maurisafe.demo.password'), (string) $request->input('password'))) {
            throw ValidationException::withMessages([
                'password' => __('That password is not right. Ask Maurisafe for the preview password.'),
            ])->redirectTo($to);
        }

        Cookie::queue(Demo::COOKIE, Demo::pass(), 60 * 24 * (int) config('maurisafe.demo.remember_days', 30));

        return redirect($to);
    }
}
