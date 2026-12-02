<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * The last step of every successful staff sign-in, shared by the password
 * step (accounts without two-factor yet) and the two-factor step.
 */
class StaffLogin
{
    public const PENDING_KEY = 'login.pending';

    public static function complete(Request $request, User $user, string $method = 'password'): RedirectResponse
    {
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->forget(self::PENDING_KEY);
        $request->session()->put('locale', $user->locale);

        $user->recordSuccessfulLogin($request->ip());
        Audit::record('login', $user, [], ['method' => $method], $user);

        // Accounts without two-factor are sent to set it up by the two-factor middleware.
        return redirect()->intended(route($user->homeRoute()));
    }

    /** The user who passed the password step and still owes a code, if still valid. */
    public static function pendingUser(Request $request): ?User
    {
        $pending = $request->session()->get(self::PENDING_KEY);
        if (! is_array($pending) || ($pending['expires_at'] ?? 0) < now()->getTimestamp()) {
            $request->session()->forget(self::PENDING_KEY);

            return null;
        }

        return User::find($pending['id']);
    }

    public static function startChallenge(Request $request, User $user): void
    {
        $request->session()->put(self::PENDING_KEY, [
            'id' => $user->getKey(),
            'expires_at' => now()->getTimestamp() + config('maurisafe.auth.challenge_minutes') * 60,
        ]);
    }
}
