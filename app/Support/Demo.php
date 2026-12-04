<?php

namespace App\Support;

/**
 * The private preview (live demo) switch. See config('maurisafe.demo').
 */
class Demo
{
    public const COOKIE = 'ms_preview';

    public static function enabled(): bool
    {
        return (bool) config('maurisafe.demo.enabled');
    }

    /** True when visitors must type the preview password first. */
    public static function gated(): bool
    {
        return self::enabled() && filled(config('maurisafe.demo.password'));
    }

    /**
     * Demo seeders run locally, and on a preview server. Never on the real site.
     */
    public static function seedingRefused(): bool
    {
        return app()->isProduction() && ! self::enabled();
    }

    /** Value kept in the (encrypted) preview cookie: changes when the password changes. */
    public static function pass(): string
    {
        return hash_hmac('sha256', (string) config('maurisafe.demo.password'), (string) config('app.key'));
    }
}
