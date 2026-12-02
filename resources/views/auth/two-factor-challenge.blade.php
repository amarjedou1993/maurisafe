@extends('layouts.auth')

@section('title', __('Two-step check'))

@section('content')
    @include('partials.flash')
    <header class="ms-stack ms-stack--sm">
        <span class="ms-stat__icon"><x-icon name="phone" /></span>
        <h1 class="ms-auth__title">{{ __('Two-step check') }}</h1>
    </header>

    <div id="code-panel" data-swap-panel @if ($errors->has('recovery_code')) hidden @endif>
        <form method="POST" action="{{ route('two-factor.challenge') }}" class="ms-form" data-once novalidate>
            @csrf
            <p class="ms-muted">{{ __('Open Google Authenticator (or the app you set up) on your phone, find "Maurisafe" and type the 6-digit number shown under it.') }}</p>
            <div class="ms-field @error('code') ms-field--error @enderror">
                <label class="ms-label" for="code">{{ __('Authentication code') }}</label>
                <input class="ms-input ms-input--code" type="text" id="code" name="code" data-otp
                    inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code"
                    placeholder="000000" required autofocus @disabled($errors->has('recovery_code'))
                    @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                <x-field-error name="code" />
            </div>
            <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Verify') }}</button>
            <p class="ms-small ms-muted ms-center">
                {{ __('Lost your phone?') }}
                <button type="button" class="ms-link-btn" data-swap="recovery-panel">{{ __('Use a recovery code') }}</button>
            </p>
        </form>
    </div>

    <div id="recovery-panel" data-swap-panel @unless ($errors->has('recovery_code')) hidden @endunless>
        <form method="POST" action="{{ route('two-factor.challenge') }}" class="ms-form" data-once novalidate>
            @csrf
            <p class="ms-muted">{{ __('Enter one of the recovery codes you saved when you set up two-step sign-in. Each code works once.') }}</p>
            <div class="ms-field @error('recovery_code') ms-field--error @enderror">
                <label class="ms-label" for="recovery_code">{{ __('Recovery code') }}</label>
                <input class="ms-input ms-mono" type="text" id="recovery_code" name="recovery_code" dir="ltr"
                    autocomplete="off" autocapitalize="characters" placeholder="XXXXX-XXXXX" required
                    @unless ($errors->has('recovery_code')) disabled @endunless
                    @error('recovery_code') aria-invalid="true" aria-describedby="recovery_code-error" @enderror>
                <x-field-error name="recovery_code" />
            </div>
            <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Verify') }}</button>
            <p class="ms-small ms-muted ms-center">
                <button type="button" class="ms-link-btn" data-swap="code-panel">{{ __('Use the authenticator app instead') }}</button>
            </p>
        </form>
    </div>

    <p class="ms-small ms-center"><a href="{{ route('login') }}">{{ __('Back to sign in') }}</a></p>
@endsection
