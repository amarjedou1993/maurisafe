<!doctype html>
<html lang="{{ str_replace('_', '-', $currentLocale) }}" dir="{{ $dir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0B1117">
    @hasSection('noindex')<meta name="robots" content="noindex, nofollow">@endif
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" href="{{ versioned_asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..900&family=Inter:wght@400;500;600;700&family=Cairo:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="{{ versioned_asset('assets/css/maurisafe.css') }}">
    <script src="{{ versioned_asset('assets/js/maurisafe.js') }}" defer></script>
    @stack('head')
</head>
<body class="@yield('body_class')">
    <a class="ms-skip-link" href="#main">{{ __('Skip to content') }}</a>
    @yield('body')
</body>
</html>
