@extends('layouts.auth')

@section('title', __('Set up two-step sign-in'))

@section('content')
    <header class="ms-stack ms-stack--sm">
        <span class="ms-eyebrow">{{ __('One-time setup') }}</span>
        <h1 class="ms-auth__title">{{ __('Protect your account') }}</h1>
        <p class="ms-muted">{{ __('From now on you sign in with your password and a 6-digit number from an app on your phone. Setting it up takes about two minutes.') }}</p>
    </header>

    <ol class="ms-steps">
        <li>
            <div class="ms-stack ms-stack--sm">
                <strong>{{ __('On your phone, install Google Authenticator') }}</strong>
                <span class="ms-small ms-muted">{{ __('It is free. Search for "Google Authenticator" in the Play Store (Android) or the App Store (iPhone). Microsoft Authenticator works too.') }}</span>
                <div class="ms-store-links">
                    <a class="ms-btn ms-btn--outline ms-btn--sm" href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank" rel="noopener">{{ __('Android: Play Store') }}</a>
                    <a class="ms-btn ms-btn--outline ms-btn--sm" href="https://apps.apple.com/app/google-authenticator/id388497605" target="_blank" rel="noopener">{{ __('iPhone: App Store') }}</a>
                </div>
            </div>
        </li>
        <li>
            <div class="ms-stack ms-stack--sm">
                <strong>{{ __('Open the app and scan this square') }}</strong>
                <span class="ms-small ms-muted">{{ __('In the app, tap the + button, choose "Scan a QR code", then point your phone camera at the square below.') }}</span>
                <div class="ms-qr" role="img" aria-label="{{ __('QR code for your authenticator app') }}">{!! $qrSvg !!}</div>
                <details class="ms-details">
                    <summary>{{ __('The camera does not work? Type a key instead') }}</summary>
                    <div class="ms-stack ms-stack--sm">
                        <span class="ms-small ms-muted">{{ __('In the app, tap +, choose "Enter a setup key", type "Maurisafe" as the name and copy this key:') }}</span>
                        <div class="ms-secret">
                            <span id="secret-key">{{ $secret }}</span>
                            <button type="button" class="ms-btn ms-btn--ghost ms-btn--sm" data-copy-target="secret-key" data-copied-text="{{ __('Copied') }}">
                                <x-icon name="copy" /><span data-copy-label>{{ __('Copy') }}</span>
                            </button>
                        </div>
                    </div>
                </details>
            </div>
        </li>
        <li>
            <div class="ms-stack ms-stack--sm">
                <strong>{{ __('Find the 6-digit number in the app') }}</strong>
                <span class="ms-small ms-muted">{{ __('After scanning, the app shows a line called "Maurisafe" with a 6-digit number under it, like this example. The number changes every 30 seconds; any current one works.') }}</span>
                <div class="ms-app-mock" aria-hidden="true">
                    <span class="ms-app-mock__bar">Google Authenticator</span>
                    <div class="ms-app-mock__row">
                        <div class="ms-stack ms-stack--xs">
                            <span class="ms-app-mock__name">Maurisafe: {{ auth()->user()->email }}</span>
                            <span class="ms-app-mock__code">123 456</span>
                        </div>
                        <svg class="ms-app-mock__timer" viewBox="0 0 26 26" fill="none" stroke-width="4">
                            <circle cx="13" cy="13" r="10" stroke="currentColor" opacity=".15"/>
                            <circle cx="13" cy="13" r="10" stroke-dasharray="63" stroke-dashoffset="22" transform="rotate(-90 13 13)" stroke-linecap="round"/>
                        </svg>
                    </div>
                    <span class="ms-app-mock__hint"><x-icon name="info" />{{ __('Example only. Use the number on your own phone.') }}</span>
                </div>
            </div>
        </li>
        <li>
            <form method="POST" action="{{ route('two-factor.setup') }}" class="ms-form" data-once novalidate>
                @csrf
                <div class="ms-field @error('code') ms-field--error @enderror">
                    <label class="ms-label" for="code">{{ __('Type that 6-digit number here') }}</label>
                    <input class="ms-input ms-input--code" type="text" id="code" name="code" data-otp
                        inputmode="numeric" pattern="[0-9]*" maxlength="6" autocomplete="one-time-code"
                        placeholder="000000" required
                        @error('code') aria-invalid="true" aria-describedby="code-error" @enderror>
                    <x-field-error name="code" />
                </div>
                <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Turn on two-step sign-in') }}</button>
                <p class="ms-hint">{{ __('Keep the app: you will need a new number from it each time you sign in.') }}</p>
            </form>
        </li>
    </ol>

    <form method="POST" action="{{ route('logout') }}" class="ms-center">
        @csrf
        <button type="submit" class="ms-link-btn ms-small">{{ __('Sign out and do this later') }}</button>
    </form>
@endsection
