@extends('layouts.auth')

@section('title', __('Sign in'))

@section('content')
    <header class="ms-stack ms-stack--sm">
        <h1 class="ms-auth__title">{{ __('Staff sign in') }}</h1>
        <p class="ms-muted">{{ __('Use your Maurisafe staff email and password.') }}</p>
    </header>

    @include('partials.flash')

    <form method="POST" action="{{ route('login') }}" class="ms-form" data-once novalidate>
        @csrf
        <div class="ms-field @error('email') ms-field--error @enderror">
            <label class="ms-label" for="email">{{ __('Email') }}</label>
            <input class="ms-input" type="email" id="email" name="email" value="{{ old('email') }}"
                autocomplete="username" inputmode="email" required autofocus dir="ltr"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error name="email" />
        </div>

        <div class="ms-field @error('password') ms-field--error @enderror">
            <div class="ms-label__row">
                <label class="ms-label" for="password">{{ __('Password') }}</label>
                <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            </div>
            <x-password-input name="password" />
            <x-field-error name="password" />
        </div>

        <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">
            {{ __('Continue') }} <x-icon name="arrow-right" class="ms-flip-rtl" />
        </button>
    </form>
@endsection
