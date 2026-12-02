@extends('layouts.site')

@section('noindex', true)

@section('content')
<section class="ms-section ms-error-page">
    <div class="ms-container ms-stack ms-stack--lg">
        <span class="ms-error-page__code" aria-hidden="true">@yield('code')</span>
        <h1 class="ms-display ms-h2">@yield('heading')</h1>
        <p class="ms-lead">@yield('message')</p>
        <div class="ms-cluster">
            <a href="{{ localized_route('home') }}" class="ms-btn ms-btn--primary">{{ __('Back to home') }}</a>
            <a href="{{ localized_route('courses.index') }}" class="ms-btn ms-btn--outline">{{ __('Browse courses') }}</a>
        </div>
    </div>
</section>
@endsection
