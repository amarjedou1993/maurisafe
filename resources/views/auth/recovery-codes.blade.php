@extends('layouts.auth')

@section('title', __('Recovery codes'))

@section('content')
    <header class="ms-stack ms-stack--sm">
        <span class="ms-stat__icon"><x-icon name="key" /></span>
        <h1 class="ms-auth__title">{{ __('Save your recovery codes') }}</h1>
        <p class="ms-muted">{{ __('If you lose your phone, each of these codes lets you sign in once. Keep them somewhere safe, away from your phone.') }}</p>
    </header>

    <div class="ms-alert ms-alert--warning" role="note">
        <x-icon name="alert" />
        <div>{{ __('This is the only time these codes are shown.') }}</div>
    </div>

    <ul class="ms-codes" id="recovery-codes">
        @foreach ($codes as $code)
            <li>{{ $code }}</li>
        @endforeach
    </ul>

    <div class="ms-cluster">
        <button type="button" class="ms-btn ms-btn--outline" data-copy-target="recovery-codes" data-copied-text="{{ __('Copied') }}">
            <x-icon name="copy" /><span data-copy-label>{{ __('Copy codes') }}</span>
        </button>
        <button type="button" class="ms-btn ms-btn--outline" data-print>
            <x-icon name="printer" />{{ __('Print') }}
        </button>
    </div>

    <a href="{{ route(auth()->user()->homeRoute()) }}" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">
        {{ __('I have saved them, continue') }} <x-icon name="arrow-right" class="ms-flip-rtl" />
    </a>
@endsection
