<?php

namespace App\Support;

use App\Enums\StaffRole;
use App\Models\User;
use App\Notifications\StaffAccessLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * Rules and actions behind the Staff accounts screen.
 *
 * Nobody ever types a password for someone else: a new account, or one whose
 * password a super admin resets, gets a private link (valid 7 days) to choose
 * its own. The link is emailed, and shown once to the super admin in case the
 * email does not arrive.
 */
class StaffAccess
{
    public const BROKER = 'invites';

    /** Active super admins other than $except. */
    public static function otherActiveSuperAdmins(User $except): int
    {
        return User::where('role', StaffRole::SuperAdmin)
            ->where('is_active', true)
            ->whereKeyNot($except->getKey())
            ->count();
    }

    /** True when $user is the only active super admin left. */
    public static function isLastSuperAdmin(User $user): bool
    {
        return $user->isSuperAdmin() && $user->is_active && self::otherActiveSuperAdmins($user) === 0;
    }

    /**
     * Why $actor may not change $target's role or switch it off, or null when allowed.
     */
    public static function protectionReason(User $actor, User $target): ?string
    {
        if ($actor->is($target)) {
            return __('This is your own account. Another super admin has to change its role or disable it.');
        }

        if (self::isLastSuperAdmin($target)) {
            return __('This is the only active super admin. Make someone else a super admin first.');
        }

        return null;
    }

    /**
     * Make a fresh "choose your password" link and email it.
     *
     * @param  'invite'|'reset'  $kind
     * @return array{url: string, sent: bool}
     */
    public static function issueLink(User $user, string $kind): array
    {
        $token = Password::broker(self::BROKER)->createToken($user);
        $url = route('invitation.show', ['token' => $token, 'email' => $user->email]);

        try {
            $user->notify(new StaffAccessLink($url, $kind));
            $sent = true;
        } catch (Throwable $e) {
            // The super admin still sees the link on screen and can pass it on.
            Log::warning('Staff access email failed', ['user' => $user->getKey(), 'error' => $e->getMessage()]);
            $sent = false;
        }

        return ['url' => $url, 'sent' => $sent];
    }

    /** Replace the password with an unusable one, sign out everywhere and forget remembered devices. */
    public static function scramblePassword(User $user): void
    {
        $user->forceFill([
            'password' => Str::random(64),
            'remember_token' => Str::random(60),
        ])->save();

        self::signOutEverywhere($user);
        TrustedDevices::forgetAll($user);
    }

    public static function signOutEverywhere(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->getKey())->delete();
    }

    /** Time a link stays valid, for the screens and the email. */
    public static function linkDays(): int
    {
        return (int) round(config('auth.passwords.'.self::BROKER.'.expire') / 1440);
    }
}
