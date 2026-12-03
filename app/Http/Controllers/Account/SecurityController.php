<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function show(Request $request): View
    {
        return view('account.security', ['user' => $request->user()]);
    }

    public function updateName(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('name', [
            'name' => ['required', 'string', 'max:255'],
        ], [], ['name' => __('full name')]);

        $user = $request->user();
        $name = preg_replace('/\s+/u', ' ', trim($data['name']));

        if ($name !== $user->name) {
            $old = $user->name;
            $user->forceFill(['name' => $name])->save();
            Audit::record('account.name_changed', $user, ['name' => $old], ['name' => $name]);
        }

        return back()->with('status', __('Your name is saved.'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $request->input('password')])->save();

        // Sign out every other browser that uses this account.
        DB::table('sessions')
            ->where('user_id', $user->getKey())
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        Audit::record('password.changed', $user);

        return back()->with('status', __('Password changed. Other devices have been signed out.'));
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validateWithBag('recovery', [
            'current_password' => ['required', 'current_password'],
        ]);

        $codes = $request->user()->replaceRecoveryCodes();
        Audit::record('two_factor.recovery_regenerated', $request->user());

        return redirect()->route('two-factor.recovery-codes')->with('recovery_codes', $codes);
    }
}
