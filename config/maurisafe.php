<?php

return [

    /*
    | Languages the website is offered in (English and Arabic only).
    | "dir" drives right-to-left layout; "prefix" is the URL prefix of the
    | public pages (English at the root, Arabic under /ar); "og" is the
    | Open Graph locale. Courses can still be taught in French: that is a
    | session field, not a website language.
    */
    'locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr', 'prefix' => '', 'og' => 'en_US'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl', 'prefix' => 'ar', 'og' => 'ar_AR'],
    ],

    /*
    | Contact details shown across the public site and in structured data.
    */
    'contact' => [
        'email' => env('MAURISAFE_EMAIL', 'contact@maurisafe.com'),
        'phone' => '+222 46 02 95 22',
        'phone_link' => '+22246029522',
        'whatsapp' => 'https://wa.me/22246029522',
        'po_box' => 'BP 8196',
        'city' => 'Nouakchott',
        'country' => 'MR',
        'registration_number' => '130491/519',
        'founded' => '2025-04',
    ],

    /*
    | Where new "Reserve a seat" requests and contact messages are emailed.
    | Leave empty to only store them (staff read them in the back office).
    | Sending never blocks a request: if mail fails, the request is still saved.
    */
    'notify_email' => env('MAURISAFE_NOTIFY_EMAIL'),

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
