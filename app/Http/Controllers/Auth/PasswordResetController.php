<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\TrustedDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Forgotten password by email link. Remembered devices are forgotten, so
 * the next sign-in asks for an emailed code on every browser.
 */
class PasswordResetController extends Controller
{
    public function request(): View
    {
        return view('auth.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email', 'max:255']]);

        $email = Str::lower(trim($request->string('email')));
        $user = User::where('email', $email)->where('is_active', true)->first();

        if ($user !== null) {
            Password::sendResetLink(['email' => $email]);
            Audit::record('password.reset_requested', $user, [], [], $user);
        }

        // Same answer either way, so the form cannot be used to find staff emails.
        return back()->with('status', __('If that email belongs to a staff account, a reset link is on its way.'));
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                DB::table('sessions')->where('user_id', $user->getKey())->delete();
                TrustedDevices::forgetAll($user);
                Audit::record('password.reset', $user, [], [], $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('This reset link is invalid or has expired.')]);
        }

        return redirect()->route('login')->with('status', __('Your password has been changed. You can sign in now.'));
    }
}
