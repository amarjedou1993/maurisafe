@extends('layouts.base')

@section('noindex', true)
@section('no_page_cache', true)
@section('title', __('Private preview'))

@section('body')
<div class="ms-auth">
    <aside class="ms-auth__panel" aria-hidden="true">
        @include('partials.brand', ['light' => true])
        <div class="ms-stack ms-stack--lg">
            <span class="ms-eyebrow">{{ __('Private preview') }}</span>
            <p class="ms-display ms-auth__headline">{!! __('The new maurisafe.com, <span class="ms-sline">before launch.</span>') !!}</p>
            <ul class="ms-auth__points">
                <li><x-icon name="globe" />{{ __('Public site in English and Arabic') }}</li>
                <li><x-icon name="lock" />{{ __('Back office with emailed sign-in codes') }}</li>
                <li><x-icon name="file" />{{ __('Reviewer portal for exam papers') }}</li>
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
                <header class="ms-stack ms-stack--sm">
                    <h1 class="ms-auth__title">{{ __('Private preview') }}</h1>
                    <p class="ms-muted">{{ __('This is a preview of the new Maurisafe website. Enter the preview password you were given.') }}</p>
                </header>

                <form method="POST" action="{{ route('demo.unlock') }}" class="ms-form" data-turbo="false" novalidate>
                    @csrf
                    <input type="hidden" name="to" value="{{ $to }}">
                    <div class="ms-field @error('password') ms-field--error @enderror">
                        <label class="ms-label" for="password">{{ __('Preview password') }}</label>
                        <x-password-input name="password" autocomplete="off" autofocus />
                        <x-field-error name="password" />
                    </div>

                    <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">
                        {{ __('Open the preview') }} <x-icon name="arrow-right" class="ms-flip-rtl" />
                    </button>
                </form>
            </div>
        </main>
        <p class="ms-auth__foot">{{ __('Not the live site. Content and dates are examples.') }}</p>
    </div>
</div>
@endsection
