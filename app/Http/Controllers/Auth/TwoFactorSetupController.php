<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\Totp;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Every staff account must set up two-factor before it can use the site.
 * The secret lives in the session until the person proves their app works.
 */
class TwoFactorSetupController extends Controller
{
    private const SECRET_KEY = 'two_factor.setup_secret';

    public function show(Request $request, Totp $totp): View|RedirectResponse
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('account.security');
        }

        $secret = $request->session()->get(self::SECRET_KEY);
        if (! is_string($secret)) {
            $secret = $totp->generateSecret();
            $request->session()->put(self::SECRET_KEY, $secret);
        }

        $uri = $totp->provisioningUri($secret, $user->email, config('maurisafe.auth.two_factor_issuer'));

        return view('auth.two-factor-setup', [
            'qrSvg' => $this->qrSvg($uri),
            'secret' => trim(chunk_split($secret, 4, ' ')),
        ]);
    }

    public function store(Request $request, Totp $totp): RedirectResponse
    {
        $user = $request->user();
        $secret = $request->session()->get(self::SECRET_KEY);

        if ($user->hasTwoFactorEnabled() || ! is_string($secret)) {
            return redirect()->route('two-factor.setup');
        }

        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);

        if ($totp->verify($secret, $data['code']) === null) {
            throw ValidationException::withMessages(['code' => __('That code is not valid. Check the time on your phone and try again.')]);
        }

        $user->enableTwoFactor($secret);
        $codes = $user->replaceRecoveryCodes();
        $request->session()->forget(self::SECRET_KEY);

        Audit::record('two_factor.enabled', $user);

        return redirect()->route('two-factor.recovery-codes')->with('recovery_codes', $codes);
    }

    /** Shows freshly made recovery codes once; a reload sends the person on. */
    public function recoveryCodes(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('recovery_codes');
        if (! is_array($codes)) {
            return redirect()->route($request->user()->homeRoute());
        }

        return view('auth.recovery-codes', ['codes' => $codes]);
    }

    private function qrSvg(string $uri): string
    {
        $renderer = new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString($uri);

        // Drop the XML prolog so the SVG can sit inline in the page.
        return trim(preg_replace('/^<\?xml[^>]*>\s*/', '', $svg) ?? '');
    }
}
