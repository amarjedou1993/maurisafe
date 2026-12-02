<?php

if (! function_exists('versioned_asset')) {
    /** URL of a file in public/ with its modified time appended, so browsers fetch new CSS/JS after a deploy. */
    function versioned_asset(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}
