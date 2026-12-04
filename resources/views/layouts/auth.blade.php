@extends('layouts.base')

@section('noindex', true)
{{-- Sign-in pages (codes, countdowns, tokens) are never kept in the in-memory page cache. --}}
@section('no_page_cache', true)

@section('body')
<div class="ms-auth">
    <aside class="ms-auth__panel" aria-hidden="true">
        @include('partials.brand', ['light' => true])
        <div class="ms-stack ms-stack--lg">
            <span class="ms-eyebrow">{{ __('Staff area') }}</span>
            <p class="ms-display ms-auth__headline">{!! __('Safety work starts <span class="ms-sline">here.</span>') !!}</p>
            <ul class="ms-auth__points">
                <li><x-icon name="lock" />{{ __('Two-step sign-in for every staff account') }}</li>
                <li><x-icon name="file" />{{ __('Exam papers stay private, every view is logged') }}</li>
                <li><x-icon name="globe" />{{ __('Works in English and Arabic') }}</li>
            </ul>
        </div>
        <p class="ms-faint ms-small">© {{ date('Y') }} Maurisafe · Nouakchott</p>
    </aside>

    <div class="ms-auth__main">
        <div class="ms-auth__top">
            @include('partials.brand')
            @include('partials.lang-switch')
        </div>
        <main id="main" class="ms-auth__body">
            <div class="ms-auth__card">
                @yield('content')
            </div>
        </main>
        <p class="ms-auth__foot">{{ __('For Maurisafe staff and appointed reviewers only. Activity on this site is recorded.') }}</p>
    </div>
</div>
@endsection
