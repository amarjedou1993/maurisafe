<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\Audit;
use App\Support\LoginCode;
use App\Support\StaffLogin;
use App\Support\TrustedDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Second sign-in step: the 6-digit code emailed after a correct password.
 * "Remember this device" skips this step on the same browser for 30 days.
 */
class LoginCodeController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $user = StaffLogin::pendingUser($request);
        if ($user === null) {
            return redirect()->route('login');
        }

        return view('auth.login-code', [
            'email' => self::maskEmail($user->email),
            'resendIn' => LoginCode::secondsUntilResend($user),
            'minutes' => (int) config('maurisafe.auth.code_minutes'),
            'rememberDays' => (int) config('maurisafe.auth.remember_days'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = StaffLogin::pendingUser($request);
        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => __('Your sign-in took too long. Please start again.')]);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'remember' => ['nullable', 'boolean'],
        ]);

        if ($user->isLocked() || ! $user->is_active) {
            $request->session()->forget(StaffLogin::PENDING_KEY);

            return redirect()->route('login')->withErrors(['email' => __('This account cannot sign in right now.')]);
        }

        $result = LoginCode::check($user, $data['code']);

        if ($result === 'ok') {
            if ($request->boolean('remember')) {
                TrustedDevices::remember($request, $user);
            }

            return StaffLogin::complete($request, $user, 'email_code');
        }

        if ($result === 'expired') {
            Audit::record('login_code.failed', $user, [], ['reason' => 'expired'], $user);

            throw ValidationException::withMessages(['code' => __('This code has expired. Send a new one below.')]);
        }

        $lockedNow = $user->registerFailedAttempt();
        Audit::record($lockedNow ? 'account_locked' : 'login_code.failed', $user, [], ['reason' => 'wrong_code'], $user);

        if ($lockedNow) {
            LoginCode::clear($user);
            $request->session()->forget(StaffLogin::PENDING_KEY);

            return redirect()->route('login')->withErrors([
                'email' => __('Too many failed attempts. This account is locked for :minutes minutes.', ['minutes' => $user->lockMinutesRemaining()]),
            ]);
        }

        throw ValidationException::withMessages(['code' => __('That code is not right. Check the latest email and try again.')]);
    }

    public function resend(Request $request): RedirectResponse
    {
        $user = StaffLogin::pendingUser($request);
        if ($user === null) {
            return redirect()->route('login')->withErrors(['email' => __('Your sign-in took too long. Please start again.')]);
        }

        if ($user->isLocked() || ! $user->is_active) {
            $request->session()->forget(StaffLogin::PENDING_KEY);

            return redirect()->route('login')->withErrors(['email' => __('This account cannot sign in right now.')]);
        }

        return redirect()->route('login.code')->with(self::flashFor(LoginCode::send($user, resend: true), resend: true));
    }

    /**
     * What the code page says after a send attempt.
     *
     * @param  'sent'|'wait'|'limit'|'failed'  $status
     * @return array<string, string>
     */
    public static function flashFor(string $status, bool $resend = false): array
    {
        return match ($status) {
            'sent' => $resend ? ['status' => __('A new code is on its way. Only the newest code works.')] : [],
            'wait' => ['code_notice' => __('Please wait a moment before asking for another code.')],
            'limit' => ['code_notice' => __('Too many codes were sent. Wait :minutes minutes, then try again.', ['minutes' => config('maurisafe.auth.code_window_minutes')])],
            default => ['code_notice' => __('We could not send the email just now. Try "Send a new code" in a minute, or contact a super admin.')],
        };
    }

    /** "a••••@maurisafe.com": enough to recognise, not enough to harvest. */
    public static function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).str_repeat('•', max(1, min(5, mb_strlen($local) - 1))).'@'.$domain;
    }
}
