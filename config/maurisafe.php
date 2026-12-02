<?php

return [

    /*
    | Languages the site is offered in. "dir" drives right-to-left layout.
    | French is a guess from the old site and can be switched on here.
    */
    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl'],
        // 'fr' => ['name' => 'French', 'native' => 'Français', 'dir' => 'ltr'],
    ],

    /*
    | Staff sign-in hardening.
    */
    'auth' => [
        // Wrong passwords or codes in a row before the account is locked.
        'max_attempts' => (int) env('AUTH_MAX_ATTEMPTS', 5),
        // How long a locked account stays locked.
        'lockout_minutes' => (int) env('AUTH_LOCKOUT_MINUTES', 15),
        // How long the two-factor step stays open after a correct password.
        'challenge_minutes' => 5,
        // Shown as the account issuer in authenticator apps.
        'two_factor_issuer' => env('TWO_FACTOR_ISSUER', 'Maurisafe'),
        'recovery_codes' => 8,
    ],

];
