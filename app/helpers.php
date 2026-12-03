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

if (! function_exists('photo_file')) {
    /**
     * Where a site photo lives, relative to public/, or null while there is none.
     * The client's own photo (assets/img/photos/<name>.webp|jpg|jpeg|png) always wins.
     * Until it arrives, a free stock photo from assets/img/photos/stock/ stands in
     * (Unsplash License, see stock/CREDITS.md). Delete the stock folder to show none.
     */
    function photo_file(string $name): ?string
    {
        foreach (['assets/img/photos', 'assets/img/photos/stock'] as $dir) {
            foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
                $path = "{$dir}/{$name}.{$ext}";
                if (is_file(public_path($path))) {
                    return $path;
                }
            }
        }

        return null;
    }
}

if (! function_exists('photo_url')) {
    /**
     * URL of a site photo, or null while it has not been supplied (see photo_file).
     */
    function photo_url(string $name): ?string
    {
        $path = photo_file($name);

        return $path ? versioned_asset($path) : null;
    }
}

if (! function_exists('photo_srcset')) {
    /**
     * A srcset for a site photo when a phone-size copy sits beside it
     * (<name>-720.<ext>), so phones download a third of the bytes. Null otherwise.
     */
    function photo_srcset(string $name): ?string
    {
        $path = photo_file($name);
        if (! $path) {
            return null;
        }
        $small = preg_replace('/\.(\w+)$/', '-720.$1', $path);
        if (! is_file(public_path($small))) {
            return null;
        }
        [$width] = @getimagesize(public_path($path)) ?: [0];

        return $width > 720 ? versioned_asset($small).' 720w, '.versioned_asset($path).' '.$width.'w' : null;
    }
}

if (! function_exists('photo_is_stock')) {
    /** True while a site photo is still the stand-in stock picture. */
    function photo_is_stock(string $name): bool
    {
        return str_contains((string) photo_file($name), '/stock/');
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
