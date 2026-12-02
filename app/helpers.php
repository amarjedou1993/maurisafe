<?php

if (! function_exists('versioned_asset')) {
    /** URL of a file in public/ with its modified time appended, so browsers fetch new CSS/JS after a deploy. */
    function versioned_asset(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}

if (! function_exists('localized_route')) {
    /**
     * URL of a public page in a language. English lives at the root (/courses),
     * Arabic under /ar (/ar/courses). Defaults to the current language.
     */
    function localized_route(string $name, array $parameters = [], ?string $locale = null, bool $absolute = true): string
    {
        $locale ??= app()->getLocale();
        if (! array_key_exists($locale, config('maurisafe.locales'))) {
            $locale = config('app.fallback_locale', 'en');
        }

        return route("site.{$locale}.{$name}", $parameters, $absolute);
    }
}

if (! function_exists('photo_url')) {
    /**
     * URL of a site photo, or null while it has not been supplied.
     * To add a photo, save it as public/assets/img/photos/<name>.jpg (or .webp / .png).
     */
    function photo_url(string $name): ?string
    {
        foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
            $path = "assets/img/photos/{$name}.{$ext}";
            if (is_file(public_path($path))) {
                return versioned_asset($path);
            }
        }

        return null;
    }
}

if (! function_exists('duration_label')) {
    /** "1 Day", "2 Days", "1 Day (6 hours)" in the current language, with Arabic dual and plural forms. */
    function duration_label(?float $days, ?int $hours = null): ?string
    {
        if ($days === null && $hours === null) {
            return null;
        }

        $hoursText = $hours ? __(':count hours', ['count' => $hours]) : null;
        if ($days === null) {
            return $hoursText;
        }

        $n = fmod($days, 1.0) === 0.0 ? (int) $days : $days;

        if (app()->getLocale() === 'ar') {
            $text = match (true) {
                $n === 1 => 'يوم واحد',
                $n === 2 => 'يومان',
                is_int($n) && $n >= 3 && $n <= 10 => $n.' أيام',
                default => $n.' يومًا',
            };
        } else {
            $text = $n == 1 ? '1 Day' : $n.' Days';
        }

        return $hoursText && $n == 1 ? $text.' ('.$hoursText.')' : $text;
    }
}

if (! function_exists('name_initials')) {
    /** "Aïcha Mint Ahmed" → "AA". For avatars of people who have no account. */
    function name_initials(?string $name): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last) ?: '?';
    }
}
