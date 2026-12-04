<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit;
use App\Support\LoginCode;
use App\Support\StaffLogin;
use App\Support\TrustedDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ]);

        $email = Str::lower(trim($data['email']));
        $user = User::where('email', $email)->first();

        if ($user === null) {
            // Same work as a real check, so response time does not reveal which emails exist.
            Hash::check($data['password'], '$2y$12$'.str_repeat('a', 53));
            Audit::record('login_failed', null, [], ['email' => $email, 'reason' => 'unknown_email']);

            throw $this->failed();
        }

        if ($user->isLocked()) {
            Audit::record('login_blocked', $user, [], ['reason' => 'locked'], $user);

            throw $this->locked($user);
        }

        if (! Hash::check($data['password'], $user->password)) {
            $lockedNow = $user->registerFailedAttempt();
            Audit::record($lockedNow ? 'account_locked' : 'login_failed', $user, [], ['reason' => 'wrong_password'], $user);

            throw $lockedNow ? $this->locked($user) : $this->failed();
        }

        if (! $user->is_active) {
            Audit::record('login_blocked', $user, [], ['reason' => 'inactive'], $user);

            throw ValidationException::withMessages(['email' => __('This account has been disabled. Contact an administrator.')]);
        }

        // A browser remembered in the last 30 days skips the emailed code.
        $device = TrustedDevices::current($request, $user);
        if ($device !== null) {
            TrustedDevices::touch($device, $request);

            return StaffLogin::complete($request, $user, 'trusted_device');
        }

        $request->session()->regenerate();
        StaffLogin::startChallenge($request, $user);

        return redirect()->route('login.code')->with(LoginCodeController::flashFor(LoginCode::send($user)));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Audit::record('logout', $request->user());

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('You have been signed out.'));
    }

    private function failed(): ValidationException
    {
        return ValidationException::withMessages(['email' => __('These details do not match our records.')]);
    }

    private function locked(User $user): ValidationException
    {
        return ValidationException::withMessages([
            'email' => __('Too many failed attempts. This account is locked for :minutes minutes.', ['minutes' => $user->lockMinutesRemaining()]),
        ]);
    }
}
