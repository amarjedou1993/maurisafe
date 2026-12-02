@extends('layouts.auth')

@section('title', __('Choose your password'))

@section('content')
    @if ($member === null)
        <header class="ms-stack ms-stack--sm">
            <span class="ms-stat__icon"><x-icon name="alert" /></span>
            <h1 class="ms-auth__title">{{ __('This link no longer works') }}</h1>
            <p class="ms-muted">{{ __('It may have expired, been used already, or been replaced by a newer one. Ask a Maurisafe super admin to send you a new link.') }}</p>
        </header>
        <a href="{{ route('login') }}" class="ms-btn ms-btn--outline ms-btn--block">{{ __('Go to sign in') }}</a>
    @else
        <header class="ms-stack ms-stack--sm">
            <span class="ms-eyebrow">{{ $member->hasTwoFactorEnabled() ? __('New password') : __('Welcome to Maurisafe') }}</span>
            <h1 class="ms-auth__title">{{ __('Hello :name, choose your password', ['name' => Str::before($member->name, ' ')]) }}</h1>
            <p class="ms-muted">{{ __('At least 12 characters, with upper and lower case letters and a number. A short sentence you will remember works well.') }}</p>
        </header>

        @unless ($member->hasTwoFactorEnabled())
            <ol class="ms-progress-steps" aria-label="{{ __('Setup steps') }}">
                <li aria-current="step"><span>1</span>{{ __('Password') }}</li>
                <li><span>2</span>{{ __('Two-step sign-in') }}</li>
                <li><span>3</span>{{ __('Done') }}</li>
            </ol>
        @endunless

        <form method="POST" action="{{ route('invitation.store') }}" class="ms-form" data-once novalidate>
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <div class="ms-field">
                <label class="ms-label" for="email">{{ __('Email') }}</label>
                <input class="ms-input" type="email" id="email" name="email" value="{{ $email }}" autocomplete="username" readonly dir="ltr">
            </div>
            <div class="ms-field @error('password') ms-field--error @enderror">
                <label class="ms-label" for="password">{{ __('New password') }}</label>
                <x-password-input name="password" autocomplete="new-password" />
                <x-field-error name="password" />
            </div>
            <div class="ms-field">
                <label class="ms-label" for="password_confirmation">{{ __('Repeat new password') }}</label>
                <x-password-input name="password_confirmation" autocomplete="new-password" />
            </div>
            <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Save and continue') }} <x-icon name="arrow-right" class="ms-btn__arrow ms-flip-rtl" /></button>
        </form>
    @endif
@endsection
