@extends('layouts.base')

{{--
    Public site layout. Pages set:
      @section('title')        unique page title (brand is appended)
      @section('description')  meta description, 150-160 characters
      $schema                  optional JSON-LD array (App\Support\StructuredData)
    $alternates (same page in each language) comes from AppServiceProvider.
--}}

@php
    $contact = config('maurisafe.contact');
    $canonical = $alternates[$currentLocale] ?? url()->current();
    $description = trim($__env->yieldContent('description')) ?: __('Certified HSE training and consultancy for high-risk industries across Mauritania.');
    $pageTitle = trim($__env->yieldContent('title'));
    $ogImage = photo_url('og-image') ?? asset('assets/img/og-default.jpg');
    $nav = [
        ['about', __('About'), localized_route('about')],
        ['courses', __('Training'), localized_route('courses.index')],
        ['consultancy', __('Consultancy'), localized_route('home').'#consultancy'],
        ['sectors', __('Sectors'), localized_route('home').'#sectors'],
        ['contact', __('Contact'), localized_route('contact')],
    ];
    $active = $active ?? null;
@endphp

@push('head')
    <link rel="stylesheet" href="{{ versioned_asset('assets/css/page-transitions.css') }}">
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ $canonical }}">
    @foreach ($alternates as $code => $href)
        <link rel="alternate" hreflang="{{ $code }}" href="{{ $href }}">
    @endforeach
    @isset($alternates['en'])
        <link rel="alternate" hreflang="x-default" href="{{ $alternates['en'] }}">
    @endisset
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ __('Maurisafe') }}">
    <meta property="og:title" content="{{ $pageTitle ? $pageTitle.' · '.__('Maurisafe') : __('Maurisafe') }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ $canonical }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="{{ $locales[$currentLocale]['og'] ?? 'en_US' }}">
    @foreach ($locales as $code => $l)
        @continue($code === $currentLocale)
        <meta property="og:locale:alternate" content="{{ $l['og'] }}">
    @endforeach
    <meta name="twitter:card" content="summary_large_image">
    @isset($schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
    @endisset
@endpush

@section('body')
<div class="ms-utility-bar">
    <div class="ms-container ms-utility-bar__inner">
        <div class="ms-cluster ms-utility-bar__info">
            <span class="ms-utility-bar__badge"><x-icon name="shield" />{{ __('Highfield Approved Training Center') }}</span>
            <a href="tel:{{ $contact['phone_link'] }}" class="ms-ltr ms-hide-sm">{{ $contact['phone'] }}</a>
            <a href="mailto:{{ $contact['email'] }}" class="ms-hide-sm">{{ $contact['email'] }}</a>
        </div>
        <nav class="ms-cluster ms-utility-bar__langs" aria-label="{{ __('Language') }}">
            @foreach ($locales as $code => $l)
                @if ($code === $currentLocale)
                    <span aria-current="true" lang="{{ $code }}">{{ $l['native'] }}</span>
                @else
                    <a href="{{ $alternates[$code] ?? localized_route('home', [], $code) }}" lang="{{ $code }}" hreflang="{{ $code }}">{{ $l['native'] }}</a>
                @endif
            @endforeach
        </nav>
    </div>
</div>

<header class="ms-header ms-site-header" data-site-header>
    <div class="ms-container ms-site-header__inner">
        @include('partials.brand')
        <button type="button" class="ms-btn ms-btn--outline ms-btn--icon ms-menu-btn" data-menu-toggle aria-controls="site-nav" aria-expanded="false" aria-label="{{ __('Menu') }}">
            <x-icon name="menu" data-icon="open" /><x-icon name="close" data-icon="close" hidden />
        </button>
        <nav class="ms-site-nav" id="site-nav" aria-label="{{ __('Main') }}">
            <ul class="ms-site-nav__links">
                @foreach ($nav as [$key, $label, $href])
                    <li><a href="{{ $href }}" class="ms-navlink" @if ($active === $key) aria-current="page" @endif>{{ $label }}</a></li>
                @endforeach
            </ul>
            <a href="{{ localized_route('reserve') }}" class="ms-btn ms-btn--primary ms-btn--sm">{{ __('Reserve a seat') }}</a>
        </nav>
    </div>
</header>

<main id="main">
    @yield('content')
</main>

<footer class="ms-site-footer">
    <div class="ms-container ms-stack ms-stack--lg">
        <div class="ms-site-footer__grid">
            <div class="ms-stack">
                @include('partials.brand', ['light' => true])
                <p>{{ __('Empowering safer workplaces through world-class training.') }}</p>
                <x-highfield-badge :light="true" class="ms-highfield--footer" />
            </div>
            <nav class="ms-stack ms-stack--sm" aria-label="{{ __('Training') }}">
                <span class="ms-site-footer__title">{{ __('Training') }}</span>
                <a href="{{ localized_route('courses.index') }}#calendar">{{ __('Upcoming courses') }}</a>
                <a href="{{ localized_route('courses.index') }}">{{ __('Accredited qualifications') }}</a>
                <a href="{{ localized_route('reserve', ['type' => 'private_session']) }}">{{ __('Private team sessions') }}</a>
                <a href="{{ localized_route('home') }}#consultancy">{{ __('HSE consultancy') }}</a>
            </nav>
            <nav class="ms-stack ms-stack--sm" aria-label="{{ __('Company') }}">
                <span class="ms-site-footer__title">{{ __('Company') }}</span>
                <a href="{{ localized_route('about') }}">{{ __('About us') }}</a>
                <a href="{{ localized_route('home') }}#sectors">{{ __('Sectors') }}</a>
                <a href="{{ localized_route('reserve') }}">{{ __('Reserve a seat') }}</a>
                <a href="{{ localized_route('contact') }}">{{ __('Contact') }}</a>
            </nav>
            <div class="ms-stack ms-stack--sm">
                <span class="ms-site-footer__title">{{ __('Contact') }}</span>
                <span>{{ __('Nouakchott, Mauritania') }} · {{ $contact['po_box'] }}</span>
                <a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a>
                <a href="tel:{{ $contact['phone_link'] }}" class="ms-ltr">{{ $contact['phone'] }}</a>
                <a href="{{ $contact['whatsapp'] }}" rel="noopener" target="_blank">{{ __('WhatsApp') }}</a>
            </div>
        </div>
        <div class="ms-site-footer__bottom">
            <span>© {{ date('Y') }} {{ __('Maurisafe') }}. {{ __('All rights reserved.') }} · {{ __('Commercial Registration') }} <span class="ms-ltr">{{ $contact['registration_number'] }}</span></span>
            <a href="{{ route('login') }}" rel="nofollow">{{ __('Staff sign in') }}</a>
        </div>
    </div>
</footer>

@unless ($noActionBar ?? false)
    @include('site.partials.action-bar')
@endunless
@endsection
