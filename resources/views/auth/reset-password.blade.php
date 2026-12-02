@extends('layouts.auth')

@section('title', __('Choose a new password'))

@section('content')
    <header class="ms-stack ms-stack--sm">
        <h1 class="ms-auth__title">{{ __('Choose a new password') }}</h1>
        <p class="ms-muted">{{ __('At least 12 characters, with upper and lower case letters and a number.') }}</p>
    </header>

    <form method="POST" action="{{ route('password.update') }}" class="ms-form" data-once novalidate>
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <div class="ms-field @error('email') ms-field--error @enderror">
            <label class="ms-label" for="email">{{ __('Email') }}</label>
            <input class="ms-input" type="email" id="email" name="email" value="{{ old('email', $email) }}"
                autocomplete="username" required dir="ltr"
                @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
            <x-field-error name="email" />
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
        <button type="submit" class="ms-btn ms-btn--primary ms-btn--block ms-btn--lg">{{ __('Save new password') }}</button>
    </form>
@endsection
