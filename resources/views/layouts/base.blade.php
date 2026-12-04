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
    @endif
    <link rel="stylesheet" href="{{ versioned_asset('assets/css/maurisafe.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('assets/css/page-transitions.css') }}">
    {{-- Tiny and not deferred: it must run before the first paint (see the file). --}}
    <script src="{{ versioned_asset('assets/js/instant.js') }}"></script>
    @include('partials.speculation-rules')
    <script src="{{ versioned_asset('assets/js/maurisafe.js') }}" defer></script>
    <script src="{{ versioned_asset('assets/js/datepicker.js') }}" defer></script>
    @stack('head')
</head>
<body class="@yield('body_class')">
    <a class="ms-skip-link" href="#main">{{ __('Skip to content') }}</a>
    @yield('body')
</body>
</html>
