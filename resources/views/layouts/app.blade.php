@extends('layouts.base')

@section('noindex', true)
@section('body_class', 'ms-app-body')

@php
    $user = auth()->user();
    // Reviewers only ever use the portal, so their own account pages keep the portal menu too.
    $inReview = request()->routeIs('review.*') || $user->role === \App\Enums\StaffRole::Reviewer;
    $areaLabel = $inReview ? __('Reviewer portal') : __('Back office');
    $homeUrl = route($inReview ? 'review.dashboard' : $user->homeRoute());

    // [label, route name or null while the section is not built, icon, phase, shortcut key after "g"]
    $nav = $inReview
        ? [
            __('Review') => [
                [__('Overview'), 'review.dashboard', 'home', null, 'd'],
                [__('Papers to review'), 'review.papers.index', 'clipboard', null, 'p', \App\Support\ReviewScope::toReview(\App\Support\ReviewScope::attempts($user), $user)->count()],
                [$user->isSuperAdmin() ? __('All reviews') : __('My reviews'), 'review.reviews.index', 'message', null, 'r'],
            ],
        ]
        : [
            '' => [
                [__('Dashboard'), 'admin.dashboard', 'home', null, 'd'],
            ],
            __('Training') => [
                [__('Courses'), 'admin.courses.index', 'book', null, 'c'],
                [__('Sessions'), 'admin.sessions.index', 'calendar', null, 'e'],
                [__('Trainees'), 'admin.trainees.index', 'users', null, 't'],
                [__('Exams and results'), 'admin.exams.index', 'award', null, 'x'],
                [__('Archive'), 'admin.archive.index', 'archive', null, 'h'],
            ],
            __('Inbox') => [
                [__('Registrations'), 'admin.registrations.index', 'inbox', null, 'r', \App\Models\Registration::where('status', 'new')->count()],
                [__('Messages'), 'admin.messages.index', 'mail', null, 'm', \App\Models\ContactMessage::where('status', 'new')->count()],
                [__('Reviewer comments'), 'admin.reviews.index', 'message', null, 'v', \App\Http\Controllers\Admin\ReviewController::unreadCount()],
            ],
        ];

    if (! $inReview && $user->can('view-audit-log')) {
        $nav[__('Settings')] = [
            [__('Staff accounts'), 'admin.staff.index', 'shield', null, 's'],
            [__('Audit log'), 'admin.audit-log', 'activity', null, 'a'],
        ];
    }

    $isCurrent = fn (string $name) => request()->routeIs($name)
        || (str_ends_with($name, '.index') && request()->routeIs(Str::beforeLast($name, '.').'.*'))
        || ($name === 'admin.exams.index' && request()->routeIs('admin.results.*'));

    $otherLocale = collect($locales)->except($currentLocale)->keys()->first();
@endphp

@section('body')
<div class="ms-app" data-app>
    {{-- ── Sidebar ─────────────────────────────────────────── --}}
    <div class="ms-sidebar-col">
    <aside class="ms-sidebar" id="sidebar" aria-label="{{ __('Main menu') }}">
        <div class="ms-sidebar__top">
            @include('partials.brand', ['logoHref' => $homeUrl, 'small' => true, 'light' => true])
            <button type="button" class="ms-sidebar__close" data-nav-toggle aria-controls="sidebar" aria-label="{{ __('Close menu') }}">
                <x-icon name="close" />
            </button>
        </div>

        @if ($user->isSuperAdmin())
            <nav class="ms-areas" aria-label="{{ __('Area') }}">
                <a href="{{ route('admin.dashboard') }}" class="ms-areas__item" @unless ($inReview) aria-current="true" @endunless>
                    <x-icon name="settings" />{{ __('Back office') }}
                </a>
                <a href="{{ route('review.dashboard') }}" class="ms-areas__item" @if ($inReview) aria-current="true" @endif>
                    <x-icon name="clipboard" />{{ __('Reviewer') }}
                </a>
            </nav>
        @endif

        <button type="button" class="ms-jump" data-palette-open aria-haspopup="dialog" aria-controls="palette">
            <x-icon name="search" />
            <span class="ms-jump__label">{{ __('Search or jump to') }}</span>
            <kbd class="ms-kbd ms-kbd--dark" data-mod-key>Ctrl K</kbd>
        </button>

        <nav class="ms-sidebar__nav" aria-label="{{ __('Sections') }}">
            @foreach ($nav as $heading => $items)
                <div class="ms-sidebar__section">
                    @if ($heading !== '')<p class="ms-sidebar__heading">{{ $heading }}</p>@endif
                    @foreach ($items as $item)
                        @php [$label, $routeName, $icon, $phase, $key] = $item; $badge = $item[5] ?? 0; @endphp
                        @if ($routeName)
                            <a href="{{ route($routeName) }}" class="ms-nav-link" @if ($isCurrent($routeName)) aria-current="page" @endif
                               @if ($key) data-shortcut="g {{ $key }}" aria-keyshortcuts="G {{ strtoupper($key) }}" @endif>
                                <x-icon :name="$icon" /><span class="ms-nav-link__label">{{ $label }}</span>
                                @if ($badge)
                                    <span class="ms-nav-link__badge" title="{{ trans_choice('{1} 1 new|[2,*] :count new', $badge) }}">{{ $badge }}<span class="ms-visually-hidden"> {{ __('new') }}</span></span>
                                @elseif ($key)
                                    <kbd class="ms-nav-link__key" aria-hidden="true">G {{ strtoupper($key) }}</kbd>
                                @endif
                            </a>
                        @else
                            <span class="ms-nav-link ms-nav-link--soon" title="{{ __('Arrives in phase :n', ['n' => $phase]) }}">
                                <x-icon :name="$icon" /><span class="ms-nav-link__label">{{ $label }}</span>
                                <span class="ms-nav-link__soon">{{ __('Soon') }}</span>
                            </span>
                        @endif
                    @endforeach
                </div>
            @endforeach
        </nav>

        <div class="ms-sidebar__foot">
            <a href="{{ localized_route('home') }}" class="ms-nav-link" target="_blank" rel="noopener">
                <x-icon name="globe" /><span class="ms-nav-link__label">{{ __('View the public site') }}</span>
                <x-icon name="external" class="ms-nav-link__ext ms-flip-rtl" />
            </a>

            <details class="ms-usermenu" data-usermenu>
                <summary class="ms-usermenu__trigger">
                    <span class="ms-avatar ms-avatar--sm ms-avatar--{{ $user->role->value }}" aria-hidden="true">{{ $user->initials() }}</span>
                    <span class="ms-user__meta">
                        <span class="ms-user__name">{{ $user->name }}</span>
                        <span class="ms-user__role">{{ $user->role->label() }}</span>
                    </span>
                    <x-icon name="chevrons" class="ms-usermenu__chev" />
                </summary>
                <div class="ms-menu" role="menu">
                    <div class="ms-menu__head">
                        <span class="ms-menu__email" dir="ltr">{{ $user->email }}</span>
                    </div>
                    <a href="{{ route('account.security') }}" class="ms-menu__item" role="menuitem"><x-icon name="lock" />{{ __('Account security') }}</a>
                    @if ($otherLocale)
                        <a href="{{ route('locale', $otherLocale) }}" data-turbo="false" class="ms-menu__item" role="menuitem" lang="{{ $otherLocale }}" hreflang="{{ $otherLocale }}"><x-icon name="languages" />{{ $locales[$otherLocale]['native'] }}</a>
                    @endif
                    <button type="button" class="ms-menu__item" role="menuitem" data-shortcuts-open><x-icon name="keyboard" />{{ __('Keyboard shortcuts') }}<kbd class="ms-kbd">?</kbd></button>
                    {{-- A full page load on sign out: nothing from the signed-in pages stays in memory. --}}
                    <form method="POST" action="{{ route('logout') }}" id="logout-form" data-turbo="false">
                        @csrf
                        <button type="submit" class="ms-menu__item ms-menu__item--danger" role="menuitem"><x-icon name="logout" class="ms-flip-rtl" />{{ __('Sign out') }}</button>
                    </form>
                </div>
            </details>
        </div>
    </aside>
    </div>
    <div class="ms-backdrop" data-nav-toggle aria-hidden="true"></div>

    {{-- ── Main column ─────────────────────────────────────── --}}
    <div class="ms-main">
        <header class="ms-topbar">
            <button type="button" class="ms-topbar__menu" data-nav-toggle aria-controls="sidebar" aria-expanded="false" aria-label="{{ __('Open menu') }}">
                <x-icon name="menu" />
            </button>
            <a href="{{ $homeUrl }}" class="ms-topbar__mark" aria-label="{{ $areaLabel }}">
                <img src="{{ versioned_asset('assets/img/maurisafe-mark.svg') }}" alt="">
            </a>

            <nav class="ms-crumbs" aria-label="{{ __('You are here') }}">
                <ol>
                    <li class="ms-crumbs__area"><a href="{{ $homeUrl }}">{{ $areaLabel }}</a></li>
                    @hasSection('crumbs')
                        @yield('crumbs')
                    @else
                        @hasSection('title')<li><span aria-current="page">@yield('title')</span></li>@endif
                    @endif
                </ol>
            </nav>

            <div class="ms-topbar__actions">
                <button type="button" class="ms-topbar__btn" data-palette-open aria-haspopup="dialog" aria-controls="palette" aria-label="{{ __('Search or jump to') }}" title="{{ __('Search or jump to') }}">
                    <x-icon name="search" />
                </button>
                @if ($otherLocale)
                    <a href="{{ route('locale', $otherLocale) }}" data-turbo="false" class="ms-topbar__lang" lang="{{ $otherLocale }}" hreflang="{{ $otherLocale }}" title="{{ $locales[$otherLocale]['native'] }}">
                        <x-icon name="languages" /><span>{{ $locales[$otherLocale]['native'] }}</span>
                    </a>
                @endif
            </div>
        </header>

        <main id="main" class="ms-page" tabindex="-1">
            @yield('content')
        </main>
    </div>
</div>

@include('partials.toasts')
@include('partials.leave-dialog')
@include('partials.command-palette', ['nav' => $nav, 'user' => $user, 'inReview' => $inReview, 'otherLocale' => $otherLocale])
@endsection
