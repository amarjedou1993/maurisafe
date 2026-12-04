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
    | Private preview (live demo for the client, e.g. demo.maurisafe.com).
    | When "enabled": every page tells search engines not to index it, demo
    | data may be loaded on the server (php artisan maurisafe:demo-data), and,
    | if a password is set, visitors type it once before they see anything.
    | Leave both empty on the real site.
    */
    'demo' => [
        'enabled' => (bool) env('MAURISAFE_DEMO', false),
        'password' => env('MAURISAFE_DEMO_PASSWORD'),
        // How long a browser stays let in after the right password.
        'remember_days' => 30,
    ],

    /*
    | Staff sign-in hardening.
    */
    'auth' => [
        // Wrong passwords or codes in a row before the account is locked.
        'max_attempts' => (int) env('AUTH_MAX_ATTEMPTS', 5),
        // How long a locked account stays locked.
        'lockout_minutes' => (int) env('AUTH_LOCKOUT_MINUTES', 15),
        // How long the "enter your code" step stays open after a correct password.
        'challenge_minutes' => 15,
        // How long an emailed sign-in code works.
        'code_minutes' => 10,
        // Wait before "Send a new code" can be used again.
        'resend_seconds' => 60,
        // At most this many codes per account in each window.
        'codes_per_window' => 5,
        'code_window_minutes' => 15,
        // "Remember this device": no code needed on that browser for this long.
        'remember_days' => 30,
    ],

    /*
    | Instant page changes. Every browser fetches a page while the pointer rests on a
    | link to it (Turbo, see maurisafe.js "Page changes"). Pages that DO something just
    | by being opened must never be made ready in advance, or they would act without a
    | click: mark a message read, log a paper as viewed, switch the language.
    | List them here (path patterns, * is a wildcard). The no.preload route middleware
    | refuses such early requests on the server as a second guard.
    */
    'no_preload' => [
        '/lang/*',               // switches language for the session
        '/logout',
        '/admin/messages/*',     // opening a new message marks it read
        '/admin/results/*',      // opening a result marks reviewer comments read
        '/admin/papers/*',       // every paper view is logged
        '/review/papers/*',      // opening a paper is logged ("paper opened")
    ],

];
