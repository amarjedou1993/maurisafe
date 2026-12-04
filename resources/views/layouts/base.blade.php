<!doctype html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#043650">
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif
    <title>@hasSection('title')@yield('title') · @endif{{ __('Maurisafe') }}</title>
    <link rel="icon" href="{{ versioned_asset('assets/favicon.svg') }}" type="image/svg+xml">
    @if ($dir === 'rtl')
    <link rel="preload" href="{{ asset('assets/fonts/alexandria-arabic-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @else
    <link rel="preload" href="{{ asset('assets/fonts/inter-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('assets/fonts/schibsted-grotesk-latin-wght-normal.woff2') }}" as="font" type="font/woff2" crossorigin>
    @endif
    {{--
        App-like page changes (Turbo, see README "Instant page changes"): a click swaps the
        page in place instead of loading a new one. data-turbo-track="reload": when any of
        these change (a deploy with new CSS or JS, or the other language) the next click
        loads the page in full instead.
    --}}
    <meta name="ms-locale" content="{{ $currentLocale }}" data-turbo-track="reload">
    <meta name="view-transition" content="same-origin">
    <meta name="ms-no-preload" content="{{ json_encode(config('maurisafe.no_preload', []), JSON_UNESCAPED_SLASHES) }}">
    @isset($cspNonce)<meta name="csp-nonce" content="{{ $cspNonce }}">@endisset
    @hasSection('no_page_cache')<meta name="turbo-cache-control" content="no-cache">@endif
    <link rel="stylesheet" href="{{ versioned_asset('assets/css/maurisafe.css') }}" data-turbo-track="reload">
    <link rel="stylesheet" href="{{ versioned_asset('assets/css/page-transitions.css') }}" data-turbo-track="reload">
    {{-- Tiny and not deferred: it must run before the first paint (see the file). --}}
    <script src="{{ versioned_asset('assets/js/instant.js') }}" data-turbo-track="reload"></script>
    <script src="{{ versioned_asset('assets/js/vendor/turbo.min.js') }}" defer data-turbo-track="reload"></script>
    <script src="{{ versioned_asset('assets/js/maurisafe.js') }}" defer data-turbo-track="reload"></script>
    <script src="{{ versioned_asset('assets/js/datepicker.js') }}" defer data-turbo-track="reload"></script>
    @stack('head')
</head>
<body class="@yield('body_class')">
    <a class="ms-skip-link" href="#main">{{ __('Skip to content') }}</a>
    @yield('body')
</body>
</html>
