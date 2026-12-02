@extends('layouts.base')

{{-- Holding page. Phase 2 replaces it with the full public site. --}}

@section('body')
<header class="ms-header">
    <div class="ms-container ms-header__inner">
        @include('partials.brand')
        <nav class="ms-cluster" aria-label="{{ __('Main') }}">
            @include('partials.lang-switch')
            <a href="mailto:contact@maurisafe.com" class="ms-btn ms-btn--primary ms-btn--sm">{{ __('Contact us') }}</a>
        </nav>
    </div>
</header>

<main id="main">
    <section class="ms-hero">
        <div class="ms-hero__glow" aria-hidden="true"></div>
        <div class="ms-container ms-section ms-stack ms-stack--lg">
            <span class="ms-eyebrow">{{ __('Premier safety training · Mauritania') }}</span>
            <h1 class="ms-display ms-h1">{!! __('Lead with <span class="ms-accent-text">safety</span> excellence') !!}</h1>
            <p class="ms-lead">{{ __('Empowering Mauritania with world-class safety training. Our new website is on its way.') }}</p>
            <div class="ms-cluster">
                <a href="mailto:contact@maurisafe.com" class="ms-btn ms-btn--primary ms-btn--lg">{{ __('Ask about a course') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></a>
                <a href="tel:+22246029522" class="ms-btn ms-btn--outline ms-btn--lg ms-ltr">+222 46 02 95 22</a>
            </div>
        </div>
    </section>
    <div class="ms-hazard-bar" aria-hidden="true"></div>
</main>

<footer class="ms-footer">
    <div class="ms-container ms-cluster ms-cluster--between">
        <span>© {{ date('Y') }} Maurisafe · Nouakchott, BP 8196</span>
        <a href="{{ route('login') }}">{{ __('Staff sign in') }}</a>
    </div>
</footer>
@endsection
