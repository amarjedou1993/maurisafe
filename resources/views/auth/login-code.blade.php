@extends('layouts.auth')

@section('title', __('Check your email'))

@section('content')
    @include('partials.flash')
    <header class="ms-stack ms-stack--sm">
        <span class="ms-stat__icon"><x-icon name="mail" /></span>
        <h1 class="ms-auth__title">{{ __('Check your email') }}</h1>
        <p class="ms-muted">{!! __('We sent a 6-digit code to :email. It works for :minutes minutes.', ['email' => '<strong class="ms-ltr" dir="ltr">'.e($email).'</strong>', 'minutes' => $minutes]) !!}</p>
    </header>

    @if (session('code_notice'))
        <div class="ms-alert ms-alert--warning" role="alert"><x-icon name="alert" /><div>{{ session('code_notice') }}</div></div>
    @endif

    <form method="POST" action="{{ route('login.code') }}" class="ms-form" data-once novalidate>
        @csrf
        <div class="ms-field @error('code') ms-field--error @enderror">
            <label class="ms-label" for="code">{{ __('Sign-in code') }}</label>
            <input class="ms-input ms-input--code" type="text" id="code" name="code" data-otp data-otp-manual
                inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code"
                placeholder="000000" required autofocus dir="ltr"
                @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
            <x-field-error name="code" />
        </div>

        <label class="ms-check">
            <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
            <span>{{ __('Remember this device for :days days', ['days' => $rememberDays]) }}</span>
        </label>
        <p class="ms-hint">{{ __('Only on your own computer or phone. Not on shared ones.') }}</p>

        <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Sign in') }}</button>
    </form>

    <form method="POST" action="{{ route('login.code.resend') }}" class="ms-center" data-once>
        @csrf
        <p class="ms-small ms-muted">
            {{ __('No email? Check your spam folder, or') }}
            <button type="submit" class="ms-link-btn" data-wait="{{ $resendIn }}"
                data-wait-label="{{ __('send a new code in :seconds s') }}"
                >{{ __('send a new code') }}</button>
        </p>
    </form>

    <p class="ms-small ms-center"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
