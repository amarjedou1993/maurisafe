@extends('layouts.app')

@section('title', __('Account security'))

@section('crumbs')
    <li><span>{{ __('Your account') }}</span></li>
    <li><span aria-current="page">{{ __('Account security') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Account security') }}</h1>
            <p class="ms-page__lede">{{ __('Your name, password, two-step sign-in and recovery codes.') }}</p>
        </div>
    </header>

    <div class="ms-grid ms-grid--wide">
        <section class="ms-card ms-stack" id="your-name">
            <div class="ms-card__head">
                <h2 class="ms-card__title">{{ __('Your name') }}</h2>
            </div>
            <form method="POST" action="{{ route('account.name') }}" class="ms-form" data-once novalidate>
                @csrf
                @method('PUT')
                <div class="ms-field @error('name', 'name') ms-field--error @enderror">
                    <label class="ms-label" for="account_name">{{ __('Full name') }}</label>
                    <input class="ms-input" type="text" id="account_name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required>
                    <p class="ms-hint">{{ __('Shown at the bottom of the menu and in the greeting. Colleagues see it in the audit log.') }}</p>
                    <x-field-error name="name" bag="name" />
                </div>
                <button type="submit" class="ms-btn ms-btn--primary">{{ __('Save name') }}</button>
            </form>
        </section>
        <section class="ms-card ms-stack">
            <div class="ms-card__head">
                <h2 class="ms-card__title">{{ __('Your account') }}</h2>
            </div>
            <dl class="ms-stack">
                <div class="ms-stack ms-stack--xs"><dt class="ms-label">{{ __('Email') }}</dt><dd class="ms-ltr">{{ $user->email }}</dd></div>
                <div class="ms-stack ms-stack--xs"><dt class="ms-label">{{ __('Role') }}</dt><dd>{{ $user->role->label() }}</dd></div>
                <div class="ms-stack ms-stack--xs"><dt class="ms-label">{{ __('Last sign-in') }}</dt><dd>{{ $user->last_login_at?->format('Y-m-d H:i') ?? '—' }}</dd></div>
            </dl>
        </section>
    </div>

    <div class="ms-grid ms-grid--wide">
        <section class="ms-card ms-stack">
            <div class="ms-card__head">
                <h2 class="ms-card__title">{{ __('Two-step sign-in') }}</h2>
                <span class="ms-badge ms-badge--success ms-badge--dot">{{ __('On') }}</span>
            </div>
            <p class="ms-muted ms-small">{{ __('Turned on :date. You have :count recovery codes left.', ['date' => $user->two_factor_confirmed_at?->format('Y-m-d'), 'count' => $user->recoveryCodesLeft()]) }}</p>
            @if ($user->recoveryCodesLeft() <= 2)
                <div class="ms-alert ms-alert--warning"><x-icon name="alert" /><div>{{ __('You are running out of recovery codes. Make a new set.') }}</div></div>
            @endif
            <form method="POST" action="{{ route('account.recovery-codes') }}" class="ms-form" data-once novalidate>
                @csrf
                <div class="ms-field @error('current_password', 'recovery') ms-field--error @enderror">
                    <label class="ms-label" for="recovery_current_password">{{ __('Current password') }}</label>
                    <x-password-input name="current_password" id="recovery_current_password" bag="recovery" />
                    <x-field-error name="current_password" bag="recovery" />
                </div>
                <button type="submit" class="ms-btn ms-btn--outline">{{ __('Make new recovery codes') }}</button>
                <p class="ms-hint">{{ __('Your old codes stop working straight away.') }}</p>
            </form>
        </section>

        <section class="ms-card ms-stack">
            <div class="ms-card__head">
                <h2 class="ms-card__title">{{ __('Change password') }}</h2>
            </div>
            <form method="POST" action="{{ route('account.password') }}" class="ms-form" data-once novalidate>
                @csrf
                @method('PUT')
                <div class="ms-field @error('current_password', 'password') ms-field--error @enderror">
                    <label class="ms-label" for="current_password">{{ __('Current password') }}</label>
                    <x-password-input name="current_password" bag="password" />
                    <x-field-error name="current_password" bag="password" />
                </div>
                <div class="ms-field @error('password', 'password') ms-field--error @enderror">
                    <label class="ms-label" for="password">{{ __('New password') }}</label>
                    <x-password-input name="password" autocomplete="new-password" bag="password" />
                    <p class="ms-hint">{{ __('At least 12 characters, with upper and lower case letters and a number.') }}</p>
                    <x-field-error name="password" bag="password" />
                </div>
                <div class="ms-field">
                    <label class="ms-label" for="password_confirmation">{{ __('Repeat new password') }}</label>
                    <x-password-input name="password_confirmation" autocomplete="new-password" />
                </div>
                <button type="submit" class="ms-btn ms-btn--primary">{{ __('Change password') }}</button>
            </form>
        </section>
    </div>

@endsection
