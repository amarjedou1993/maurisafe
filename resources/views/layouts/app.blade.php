@extends('layouts.base')

@section('noindex', true)

@php
    $user = auth()->user();
    $inReview = request()->routeIs('review.*');

    // [label, route name or null while the section is not built, icon, phase]
    $nav = $inReview
        ? [
            __('Review') => [
                [__('Overview'), 'review.dashboard', 'home', null],
                [__('Passed trainees'), null, 'clipboard', 5],
                [__('My comments'), null, 'message', 5],
            ],
        ]
        : [
            __('Overview') => [
                [__('Dashboard'), 'admin.dashboard', 'home', null],
            ],
            __('Training') => [
                [__('Courses'), null, 'book', 3],
                [__('Sessions'), null, 'calendar', 3],
                [__('Trainees'), null, 'users', 4],
                [__('Exam papers'), null, 'file', 4],
            ],
            __('Inbox') => [
                [__('Registrations'), null, 'inbox', 3],
                [__('Messages'), null, 'mail', 3],
                [__('Reviewer comments'), null, 'message', 5],
            ],
        ];

    if (! $inReview && $user->can('view-audit-log')) {
        $nav[__('Settings')] = [
            [__('Staff accounts'), 'admin.staff.index', 'shield', null],
            [__('Audit log'), 'admin.audit-log', 'activity', null],
        ];
    }
@endphp

@section('body')
<div class="ms-app" data-app>
    <aside class="ms-sidebar" id="sidebar" aria-label="{{ __('Main menu') }}">
        <div class="ms-cluster ms-sidebar__brand">
            @include('partials.brand', ['logoHref' => route($user->homeRoute()), 'small' => true])
        </div>

        <nav class="ms-stack ms-stack--lg" aria-label="{{ __('Sections') }}">
            @foreach ($nav as $heading => $items)
                <div class="ms-sidebar__section">
                    <p class="ms-sidebar__heading">{{ $heading }}</p>
                    @foreach ($items as [$label, $routeName, $icon, $phase])
                        @if ($routeName)
                            <a href="{{ route($routeName) }}" class="ms-nav-link" @if (request()->routeIs($routeName) || (str_ends_with($routeName, '.index') && request()->routeIs(Str::beforeLast($routeName, '.').'.*'))) aria-current="page" @endif>
                                <x-icon :name="$icon" />{{ $label }}
                            </a>
                        @else
                            <span class="ms-nav-link ms-nav-link--soon" title="{{ __('Arrives in phase :n', ['n' => $phase]) }}">
                                <x-icon :name="$icon" />{{ $label }}
                                <span class="ms-badge">{{ __('Soon') }}</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="ms-sidebar__foot">
            @if ($user->isSuperAdmin())
                <a href="{{ route($inReview ? 'admin.dashboard' : 'review.dashboard') }}" class="ms-nav-link">
                    <x-icon name="{{ $inReview ? 'settings' : 'clipboard' }}" />{{ $inReview ? __('Back office') : __('Reviewer portal') }}
                </a>
            @endif
            <a href="{{ route('account.security') }}" class="ms-nav-link" @if (request()->routeIs('account.*')) aria-current="page" @endif>
                <x-icon name="lock" />{{ __('Account security') }}
            </a>
            <div class="ms-cluster">
                @include('partials.lang-switch')
            </div>
            <div class="ms-cluster ms-cluster--between">
                <div class="ms-user">
                    <span class="ms-avatar" aria-hidden="true">{{ $user->initials() }}</span>
                    <span class="ms-user__meta">
                        <span class="ms-user__name">{{ $user->name }}</span>
                        <span class="ms-user__role">{{ $user->role->label() }}</span>
                    </span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ms-btn ms-btn--ghost ms-btn--icon ms-btn--sm" aria-label="{{ __('Sign out') }}" title="{{ __('Sign out') }}">
                        <x-icon name="logout" class="ms-flip-rtl" />
                    </button>
                </form>
            </div>
        </div>
    </aside>
    <div class="ms-backdrop"></div>

    <div class="ms-main">
        <header class="ms-topbar">
            @include('partials.brand', ['logoHref' => route($user->homeRoute()), 'small' => true])
            <button type="button" class="ms-btn ms-btn--outline ms-btn--icon ms-btn--sm" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="{{ __('Open menu') }}">
                <x-icon name="menu" />
            </button>
        </header>
        <main id="main" class="ms-page">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@endsection
