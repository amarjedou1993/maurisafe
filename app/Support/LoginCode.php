<?php

namespace App\Support;

use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;

/**
 * The second sign-in step: a 6-digit code sent to the staff member's email.
 *
 *   LoginCode::send($user);          // 'sent' | 'wait' | 'limit' | 'failed'
 *   LoginCode::check($user, $code);  // 'ok' | 'wrong' | 'expired'
 *
 * Only a keyed hash of the code is stored. Sending a new code replaces the
 * old one, so only the latest email works. Wrong codes count towards the
 * same account lock as wrong passwords (see User::registerFailedAttempt).
 */
class LoginCode
{
    public const LENGTH = 6;

    /** @return 'sent'|'wait'|'limit'|'failed' */
    public static function send(User $user, bool $resend = false): string
    {
        if ($resend && self::secondsUntilResend($user) > 0) {
            return 'wait';
        }

        $key = 'login-code:'.$user->getKey();
        if (RateLimiter::tooManyAttempts($key, config('maurisafe.auth.codes_per_window'))) {
            Audit::record('login_code.limited', $user, [], [], $user);

            return 'limit';
        }
        RateLimiter::hit($key, config('maurisafe.auth.code_window_minutes') * 60);

        $code = str_pad((string) random_int(0, 10 ** self::LENGTH - 1), self::LENGTH, '0', STR_PAD_LEFT);
        $minutes = (int) config('maurisafe.auth.code_minutes');

        $user->forceFill([
            'login_code_hash' => self::hash($user, $code),
            'login_code_expires_at' => now()->addMinutes($minutes),
            'login_code_sent_at' => now(),
        ])->save();

        try {
            $user->notify((new LoginCodeNotification($code, $minutes))->locale($user->locale ?: config('app.locale')));
        } catch (Throwable $e) {
            Log::warning('Sign-in code email failed', ['user' => $user->getKey(), 'error' => $e->getMessage()]);
            Audit::record('login_code.send_failed', $user, [], [], $user);

            return 'failed';
        }

        Audit::record('login_code.sent', $user, [], ['resend' => $resend], $user);

        return 'sent';
    }

    /** @return 'ok'|'wrong'|'expired' */
    public static function check(User $user, string $code): string
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        if ($user->login_code_hash === null || $user->login_code_expires_at === null || $user->login_code_expires_at->isPast()) {
            return 'expired';
        }

        if (strlen($code) !== self::LENGTH || ! hash_equals($user->login_code_hash, self::hash($user, $code))) {
            return 'wrong';
        }

        // Each code works once.
        self::clear($user);

        return 'ok';
    }

    public static function clear(User $user): void
    {
        $user->forceFill(['login_code_hash' => null, 'login_code_expires_at' => null])->save();
    }

    /** Seconds before "Send a new code" may be used again (0 when it may). */
    public static function secondsUntilResend(User $user): int
    {
        if ($user->login_code_sent_at === null) {
            return 0;
        }

        $ready = $user->login_code_sent_at->copy()->addSeconds((int) config('maurisafe.auth.resend_seconds'));

        return max(0, (int) ceil(now()->diffInSeconds($ready, false)));
    }

    /** Tied to the user and the app key, so a leaked database row is no use on its own. */
    private static function hash(User $user, string $code): string
    {
        return hash_hmac('sha256', $user->getKey().'|'.$code, (string) config('app.key'));
    }
}
