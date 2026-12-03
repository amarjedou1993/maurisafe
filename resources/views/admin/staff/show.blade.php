@extends('layouts.app')

@section('title', $member->name)

@php
    $first = Str::before($member->name, ' ');
    $status = $member->staffStatus();
    $pending = $status === 'pending' && $member->last_login_at === null;
@endphp

@section('crumbs')
    <li><span>{{ __('Settings') }}</span></li>
    <li><a href="{{ route('admin.staff.index') }}">{{ __('Staff accounts') }}</a></li>
    <li><span aria-current="page">{{ $member->name }}</span></li>
@endsection

@section('content')
    @include('admin.staff._access-link')

    @error('action')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    {{-- Profile --}}
    <section class="ms-profile @unless ($member->is_active) is-muted @endunless">
        <span class="ms-avatar ms-avatar--xl ms-avatar--{{ $member->role->value }}" aria-hidden="true">{{ $member->initials() }}</span>
        <div class="ms-profile__main">
            <div class="ms-cluster">
                <h1 class="ms-page__title">{{ $member->name }}</h1>
                @if ($isSelf)<span class="ms-you">{{ __('You') }}</span>@endif
            </div>
            <p class="ms-profile__email" dir="ltr">{{ $member->email }}</p>
            <div class="ms-cluster">
                @include('admin.staff._role')
                @include('admin.staff._status')
            </div>
        </div>
        <a href="{{ route('admin.staff.edit', $member) }}" class="ms-btn ms-btn--outline ms-profile__edit"><x-icon name="pencil" />{{ __('Edit details') }}</a>
    </section>

    <div class="ms-cols ms-cols--even">
        {{-- Facts --}}
        <section class="ms-card ms-card--flush">
            <div class="ms-card__head"><h2 class="ms-card__title">{{ __('Account') }}</h2></div>
            <dl class="ms-dl ms-card__body">
                <div><dt>{{ __('Role') }}</dt><dd>{{ $member->role->label() }}</dd></div>
                <div><dt>{{ __('Language') }}</dt><dd>{{ $locales[$member->locale]['native'] ?? $member->locale }}</dd></div>
                <div>
                    <dt>{{ __('Two-step sign-in') }}</dt>
                    <dd>
                        @if ($member->hasTwoFactorEnabled())
                            <span class="ms-yes"><x-icon name="check-circle" />{{ __('On since :date', ['date' => $member->two_factor_confirmed_at->translatedFormat('j M Y')]) }}</span>
                            <span class="ms-faint ms-small">· {{ trans_choice(':count recovery code left|:count recovery codes left', $member->recoveryCodesLeft()) }}</span>
                        @else
                            <span class="ms-faint">{{ __('Not set up yet') }}</span>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt>{{ __('Last sign-in') }}</dt>
                    <dd>
                        @if ($member->last_login_at)
                            <time datetime="{{ $member->last_login_at->toIso8601String() }}">{{ $member->last_login_at->translatedFormat('j M Y, H:i') }}</time>
                            <span class="ms-faint ms-small ms-mono" dir="ltr">{{ $member->last_login_ip }}</span>
                        @else
                            <span class="ms-faint">{{ __('Never') }}</span>
                        @endif
                    </dd>
                </div>
                @if ($member->isLocked())
                    <div><dt>{{ __('Locked until') }}</dt><dd class="ms-danger-text">{{ $member->locked_until->translatedFormat('H:i') }} · {{ __('too many wrong attempts') }}</dd></div>
                @endif
                <div>
                    <dt>{{ __('Added') }}</dt>
                    <dd>{{ $member->created_at->translatedFormat('j M Y') }}@if ($member->inviter) <span class="ms-faint">· {{ __('by :name', ['name' => $member->inviter->name]) }}</span>@endif</dd>
                </div>
            </dl>
        </section>

        {{-- Actions --}}
        <section class="ms-card ms-card--flush">
            <div class="ms-card__head"><h2 class="ms-card__title">{{ __('Sign-in and access') }}</h2></div>
            <ul class="ms-actions">
                @if ($isSelf)
                    <li class="ms-actions__item">
                        <span class="ms-actions__icon"><x-icon name="lock" /></span>
                        <div><strong>{{ __('This is your account') }}</strong><p>{{ __('Change your own password and recovery codes under Account security.') }}</p></div>
                        <a href="{{ route('account.security') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Account security') }}</a>
                    </li>
                @elseif ($member->is_active)
                    @if ($pending)
                        <li class="ms-actions__item">
                            <span class="ms-actions__icon"><x-icon name="mail" /></span>
                            <div><strong>{{ __('Send the invitation again') }}</strong><p>{{ __('Makes a new link. Any older link stops working.') }}</p></div>
                            <button type="button" class="ms-btn ms-btn--outline ms-btn--sm" data-dialog-open="dlg-resend">{{ __('Resend') }}</button>
                        </li>
                    @else
                        <li class="ms-actions__item">
                            <span class="ms-actions__icon"><x-icon name="key" /></span>
                            <div><strong>{{ __('Reset password') }}</strong><p>{{ __('Their current password stops working at once and they get a link to choose a new one.') }}</p></div>
                            <button type="button" class="ms-btn ms-btn--outline ms-btn--sm" data-dialog-open="dlg-password">{{ __('Reset') }}</button>
                        </li>
                    @endif
                    @if ($member->hasTwoFactorEnabled())
                        <li class="ms-actions__item">
                            <span class="ms-actions__icon"><x-icon name="smartphone" /></span>
                            <div><strong>{{ __('Reset two-step sign-in') }}</strong><p>{{ __('For a lost or new phone. They scan a new QR code the next time they sign in.') }}</p></div>
                            <button type="button" class="ms-btn ms-btn--outline ms-btn--sm" data-dialog-open="dlg-2fa">{{ __('Reset') }}</button>
                        </li>
                    @endif
                    @if ($member->isLocked())
                        <li class="ms-actions__item">
                            <span class="ms-actions__icon"><x-icon name="unlock" /></span>
                            <div><strong>{{ __('Unlock now') }}</strong><p>{{ __('The account was locked after too many wrong attempts. Unlock it if you know it was them.') }}</p></div>
                            <form method="POST" action="{{ route('admin.staff.unlock', $member) }}" data-once>@csrf<button type="submit" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Unlock') }}</button></form>
                        </li>
                    @endif
                @endif
            </ul>

            @unless ($isSelf)
                <div class="ms-danger-zone">
                    @if ($member->is_active)
                        <div><strong>{{ __('Disable account') }}</strong><p>{{ __('They are signed out at once and cannot sign in. Nothing is deleted.') }}</p></div>
                        @if ($protection)
                            <span class="ms-small ms-faint ms-danger-zone__why"><x-icon name="lock" />{{ $protection }}</span>
                        @else
                            <button type="button" class="ms-btn ms-btn--danger ms-btn--sm" data-dialog-open="dlg-disable"><x-icon name="power" />{{ __('Disable') }}</button>
                        @endif
                    @else
                        <div><strong>{{ __('This account is disabled') }}</strong><p>{{ __('Enable it to let :name sign in again with their existing password and phone.', ['name' => $first]) }}</p></div>
                        <form method="POST" action="{{ route('admin.staff.reactivate', $member) }}" data-once>@csrf<button type="submit" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="power" />{{ __('Enable again') }}</button></form>
                    @endif
                </div>
            @endunless
        </section>
    </div>

    @if ($member->role === \App\Enums\StaffRole::Reviewer)
        @include('admin.staff._assignments')
    @endif

    {{-- History --}}
    <section class="ms-card ms-card--flush">
        <div class="ms-card__head">
            <h2 class="ms-card__title">{{ __('Recent activity') }}</h2>
            <a href="{{ route('admin.audit-log', ['user' => $member->id]) }}" class="ms-link-arrow">{{ __('All their actions') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a>
        </div>
        @if ($activity->isEmpty())
            <div class="ms-empty"><span class="ms-empty__icon"><x-icon name="activity" /></span><h3>{{ __('Nothing yet') }}</h3></div>
        @else
            <ol class="ms-timeline">
                @foreach ($activity as $log)
                    <li>
                        @include('admin.partials.audit-action', ['action' => $log->action])
                        <span class="ms-small">{{ $log->user?->is($member) ? $first : ($log->user?->name ?? __('Unknown')) }}</span>
                        <time class="ms-small ms-faint" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('Y-m-d H:i:s') }}">{{ $log->created_at->diffForHumans() }}</time>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    {{-- Confirmations --}}
    @unless ($isSelf)
        @include('admin.staff._confirm', ['id' => 'dlg-resend', 'tone' => 'primary', 'icon' => 'mail',
            'action' => route('admin.staff.resend-invite', $member),
            'title' => __('Send a new invitation to :name?', ['name' => $first]),
            'body' => __('A new link goes to :email. The previous link stops working.', ['email' => $member->email]),
            'button' => __('Send invitation')])
        @include('admin.staff._confirm', ['id' => 'dlg-password', 'tone' => 'primary', 'icon' => 'key',
            'action' => route('admin.staff.reset-password', $member),
            'title' => __('Reset :name\'s password?', ['name' => $first]),
            'body' => __('Their current password stops working now and they are signed out everywhere. A link to choose a new one goes to :email.', ['email' => $member->email]),
            'button' => __('Reset password')])
        @include('admin.staff._confirm', ['id' => 'dlg-2fa', 'tone' => 'danger', 'icon' => 'smartphone',
            'action' => route('admin.staff.reset-two-factor', $member),
            'title' => __('Reset two-step sign-in for :name?', ['name' => $first]),
            'body' => __('Only do this when you are sure it is really them asking, for example by phone. They are signed out and scan a new QR code at their next sign-in.'),
            'button' => __('Reset two-step sign-in')])
        @include('admin.staff._confirm', ['id' => 'dlg-disable', 'tone' => 'danger', 'icon' => 'power',
            'action' => route('admin.staff.deactivate', $member),
            'title' => __('Disable :name\'s account?', ['name' => $first]),
            'body' => __('They are signed out at once and cannot sign in until you enable the account again. Their history stays in the audit log.'),
            'button' => __('Disable account')])
    @endunless
@endsection
