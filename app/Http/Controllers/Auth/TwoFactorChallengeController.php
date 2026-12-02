<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\StaffLogin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        if (StaffLogin::pendingUser($request) === null) {
            return redirect()->route('login');
        }

        return view('auth.two-factor-challenge');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = StaffLogin::pendingUser($request);
        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => __('Your sign-in took too long. Please start again.')]);
        }

        $data = $request->validate([
            'code' => ['nullable', 'required_without:recovery_code', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ]);

        if ($user->isLocked() || ! $user->is_active) {
            $request->session()->forget(StaffLogin::PENDING_KEY);

            return redirect()->route('login')->withErrors(['email' => __('This account cannot sign in right now.')]);
        }

        if (! empty($data['recovery_code'])) {
            if ($user->useRecoveryCode($data['recovery_code'])) {
                Audit::record('two_factor.recovery_used', $user, [], ['codes_left' => $user->recoveryCodesLeft()], $user);

                return StaffLogin::complete($request, $user, 'recovery_code');
            }
            $field = 'recovery_code';
        } else {
            if ($user->verifyTwoFactorCode($data['code'])) {
                return StaffLogin::complete($request, $user, 'two_factor');
            }
            $field = 'code';
        }

        $lockedNow = $user->registerFailedAttempt();
        Audit::record($lockedNow ? 'account_locked' : 'two_factor.failed', $user, [], ['field' => $field], $user);

        if ($lockedNow) {
            $request->session()->forget(StaffLogin::PENDING_KEY);

            return redirect()->route('login')->withErrors([
                'email' => __('Too many failed attempts. This account is locked for :minutes minutes.', ['minutes' => $user->lockMinutesRemaining()]),
            ]);
        }

        throw ValidationException::withMessages([$field => __('That code is not valid. Please try again.')]);
    }
}
