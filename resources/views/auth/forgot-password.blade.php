@extends('layouts.auth')

@section('title', __('Forgot password'))

@section('content')
    <header class="ms-stack ms-stack--sm">
        <h1 class="ms-auth__title">{{ __('Reset your password') }}</h1>
        <p class="ms-muted">{{ __('Enter your staff email and we will send you a link to choose a new password.') }}</p>
    </header>

    @include('partials.flash')

    <form method="POST" action="{{ route('password.email') }}" class="ms-form" data-once novalidate>
        @csrf
        <div class="ms-field @error('email') ms-field--error @enderror">
            <label class="ms-label" for="email">{{ __('Email') }}</label>
            <input class="ms-input" type="email" id="email" name="email" value="{{ old('email') }}"
                autocomplete="username" inputmode="email" required autofocus dir="ltr"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error name="email" />
        </div>
        <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Send reset link') }}</button>
    </form>

    <p class="ms-small ms-center"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
