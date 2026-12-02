<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\StaffAccess;
use App\Support\StaffLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * The link a super admin sends from Staff accounts: the person chooses
 * their own password, then carries on to two-step sign-in.
 */
class InvitationController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $email = Str::lower((string) $request->query('email'));
        $user = User::where('email', $email)->where('is_active', true)->first();

        $valid = $user !== null && Password::broker(StaffAccess::BROKER)->tokenExists($user, $token);

        return view('auth.invitation', [
            'token' => $token,
            'email' => $email,
            'member' => $valid ? $user : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);

        $member = null;
        $status = Password::broker(StaffAccess::BROKER)->reset(
            ['email' => Str::lower($request->input('email'))] + $request->only('password', 'password_confirmation', 'token'),
            function (User $user, string $password) use (&$member) {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
                StaffAccess::signOutEverywhere($user);
                Audit::record('staff.password_chosen', $user, [], [], $user);
                $member = $user;
            }
        );

        if ($status !== Password::PASSWORD_RESET || $member === null || ! $member->is_active) {
            throw ValidationException::withMessages(['password' => __('This link is invalid or has expired. Ask a super admin for a new one.')]);
        }

        // Someone who already uses two-step sign-in still has to give a code.
        if ($member->hasTwoFactorEnabled()) {
            $request->session()->regenerate();
            StaffLogin::startChallenge($request, $member);

            return redirect()->route('two-factor.challenge')->with('status', __('Password saved. Now enter the code from your authenticator app.'));
        }

        // First time: sign in and go straight to two-step setup.
        return StaffLogin::complete($request, $member, 'invitation');
    }
}
