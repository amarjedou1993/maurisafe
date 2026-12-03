{{-- Stand-alone error page for server failures (500, 503). It loads nothing from the
     database, so it still renders when the app itself is the problem. --}}
@php($rtl = app()->getLocale() === 'ar')
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#043650">
    <title>@yield('title') · {{ __('Maurisafe') }}</title>
    <link rel="icon" href="{{ asset('assets/favicon.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('assets/css/maurisafe.css') }}">
</head>
<body>
    <main id="main" class="ms-section ms-error-page ms-error-page--minimal">
        <div class="ms-container ms-stack ms-stack--lg">
            <a href="{{ url($rtl ? '/ar' : '/') }}" class="ms-logo"><img src="{{ asset('assets/img/maurisafe-logo.svg') }}" alt="{{ __('Maurisafe') }}"></a>
            <span class="ms-error-page__code ms-error-page__code--{{ trim($__env->yieldContent('tone', 'warn')) }}" aria-hidden="true">@yield('code')</span>
            <h1 class="ms-display ms-h2">@yield('heading')</h1>
            <p class="ms-lead">@yield('message')</p>
            <p class="ms-muted">{{ __('Bookings by WhatsApp stay open:') }} <a href="{{ config('maurisafe.contact.whatsapp') }}" class="ms-ltr">{{ config('maurisafe.contact.phone') }}</a></p>
        </div>
    </main>
</body>
</html>
