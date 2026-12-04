<?php

namespace App\Support;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * "Remember this device for 30 days": a random token in an encrypted,
 * HTTP-only cookie, matched against a hash in trusted_devices. On a
 * remembered browser the password is still needed, but not the emailed code.
 */
class TrustedDevices
{
    public const COOKIE = 'ms_device';

    /** The remembered device this browser holds for $user, if still valid. */
    public static function current(Request $request, User $user): ?TrustedDevice
    {
        $token = $request->cookie(self::COOKIE);
        if (! is_string($token) || $token === '') {
            return null;
        }

        return $user->trustedDevices()->valid()->where('token_hash', hash('sha256', $token))->first();
    }

    public static function remember(Request $request, User $user): TrustedDevice
    {
        $days = (int) config('maurisafe.auth.remember_days');
        $token = Str::random(64);

        // This browser replaces whatever it remembered before, and expired rows are tidied away.
        $old = $request->cookie(self::COOKIE);
        if (is_string($old) && $old !== '') {
            TrustedDevice::where('token_hash', hash('sha256', $old))->delete();
        }
        $user->trustedDevices()->where('expires_at', '<=', now())->delete();

        $device = $user->trustedDevices()->create([
            'token_hash' => hash('sha256', $token),
            'label' => self::label((string) $request->userAgent()),
            'ip_address' => $request->ip(),
            'last_used_at' => now(),
            'expires_at' => now()->addDays($days),
        ]);

        Cookie::queue(Cookie::make(self::COOKIE, $token, $days * 24 * 60, null, null, null, true, false, 'lax'));
        Audit::record('device.remembered', $user, [], ['device' => $device->label, 'days' => $days], $user);

        return $device;
    }

    public static function touch(TrustedDevice $device, Request $request): void
    {
        $device->forceFill(['last_used_at' => now(), 'ip_address' => $request->ip()])->save();
    }

    /** Forget every remembered browser: the next sign-in on each asks for a code again. */
    public static function forgetAll(User $user): int
    {
        return $user->trustedDevices()->delete();
    }

    /** A short, readable name such as "Chrome · Windows" (the same in both languages). */
    public static function label(string $userAgent): string
    {
        $browser = match (true) {
            str_contains($userAgent, 'Edg/') => 'Edge',
            str_contains($userAgent, 'OPR/') => 'Opera',
            str_contains($userAgent, 'SamsungBrowser') => 'Samsung Internet',
            str_contains($userAgent, 'Firefox/') => 'Firefox',
            str_contains($userAgent, 'Chrome/') || str_contains($userAgent, 'CriOS/') => 'Chrome',
            str_contains($userAgent, 'Safari/') => 'Safari',
            default => null,
        };

        $system = match (true) {
            str_contains($userAgent, 'iPhone') => 'iPhone',
            str_contains($userAgent, 'iPad') => 'iPad',
            str_contains($userAgent, 'Android') => 'Android',
            str_contains($userAgent, 'Windows') => 'Windows',
            str_contains($userAgent, 'Mac OS X') || str_contains($userAgent, 'Macintosh') => 'Mac',
            str_contains($userAgent, 'Linux') => 'Linux',
            default => null,
        };

        return match (true) {
            $browser && $system => "{$browser} · {$system}",
            $browser !== null => $browser,
            $system !== null => $system,
            default => 'Unknown browser',
        };
    }
}
