@extends('layouts.auth')

@section('title', __('Set up two-step sign-in'))

@section('content')
    <header class="ms-stack ms-stack--sm">
        <span class="ms-eyebrow">{{ __('One-time setup') }}</span>
        <h1 class="ms-auth__title">{{ __('Protect your account') }}</h1>
        <p class="ms-muted">{{ __('Every staff account signs in with a password and a code from your phone. This takes about a minute.') }}</p>
    </header>

    <ol class="ms-steps">
        <li>
            <div class="ms-stack ms-stack--xs">
                <strong>{{ __('Install an authenticator app') }}</strong>
                <span class="ms-small ms-muted">{{ __('Google Authenticator, Microsoft Authenticator or any similar app.') }}</span>
            </div>
        </li>
        <li>
            <div class="ms-stack ms-stack--sm">
                <strong>{{ __('Scan this QR code with the app') }}</strong>
                <div class="ms-qr" role="img" aria-label="{{ __('QR code for your authenticator app') }}">{!! $qrSvg !!}</div>
                <span class="ms-small ms-muted">{{ __('Cannot scan? Enter this key instead:') }}</span>
                <div class="ms-secret">
                    <span id="secret-key">{{ $secret }}</span>
                    <button type="button" class="ms-btn ms-btn--ghost ms-btn--sm" data-copy-target="secret-key" data-copied-text="{{ __('Copied') }}">
                        <x-icon name="copy" /><span data-copy-label>{{ __('Copy') }}</span>
                    </button>
                </div>
            </div>
        </li>
        <li>
            <form method="POST" action="{{ route('two-factor.setup') }}" class="ms-form" data-once novalidate>
                @csrf
                <div class="ms-field @error('code') ms-field--error @enderror">
                    <label class="ms-label" for="code">{{ __('Enter the 6-digit code the app shows') }}</label>
                    <input class="ms-input ms-input--code" type="text" id="code" name="code" data-otp
                        inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code"
                        placeholder="000000" required
                        @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                    <x-field-error name="code" />
                </div>
                <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Turn on two-step sign-in') }}</button>
            </form>
        </li>
    </ol>

    <form method="POST" action="{{ route('logout') }}" class="ms-center">
        @csrf
        <button type="submit" class="ms-link-btn ms-small">{{ __('Sign out and do this later') }}</button>
    </form>
@endsection
