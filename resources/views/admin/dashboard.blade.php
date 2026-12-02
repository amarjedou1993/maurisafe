@extends('layouts.app')

@section('title', __('Dashboard'))

@php
    $user = auth()->user();
    $now = now()->locale(app()->getLocale());
    $hour = (int) $now->format('G');
    $greeting = $hour < 12 ? __('Good morning, :name', ['name' => Str::before($user->name, ' ')])
        : ($hour < 18 ? __('Good afternoon, :name', ['name' => Str::before($user->name, ' ')])
        : __('Good evening, :name', ['name' => Str::before($user->name, ' ')]));
@endphp

@section('content')
    {{-- Header --}}
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <p class="ms-page__kicker"><time datetime="{{ $now->toDateString() }}">{{ $now->translatedFormat('l j F Y') }}</time></p>
            <h1 class="ms-page__title">{{ $greeting }}</h1>
            <p class="ms-page__lede">
                @if ($newInbox > 0)
                    {{ trans_choice('{1} One new request is waiting in the inbox.|[2,*] :count new requests are waiting in the inbox.', $newInbox) }}
                @else
                    {{ __('The inbox is clear. Here is how the week looks.') }}
                @endif
            </p>
        </div>
        <div class="ms-cluster">
            <a href="{{ localized_route('home') }}" class="ms-btn ms-btn--outline" target="_blank" rel="noopener"><x-icon name="globe" />{{ __('View the public site') }}</a>
            @can('manage-staff')
                <a href="{{ route('admin.staff.create') }}" class="ms-btn ms-btn--primary"><x-icon name="user-plus" />{{ __('Add a staff member') }}</a>
            @endcan
        </div>
    </header>

    {{-- Key numbers --}}
    <section class="ms-kpis" aria-label="{{ __('Key numbers') }}">
        @foreach ($kpis as $kpi)
            <article class="ms-kpi ms-kpi--{{ $kpi['tone'] }}">
                <div class="ms-kpi__top">
                    <span class="ms-kpi__icon"><x-icon :name="$kpi['icon']" /></span>
                    <h2 class="ms-kpi__label">{{ $kpi['label'] }}</h2>
                </div>
                <div class="ms-kpi__body">
                    <span class="ms-kpi__value" data-count="{{ $kpi['value'] }}">{{ number_format($kpi['value']) }}</span>
                    @isset($kpi['trend'])
                        @include('admin.partials.sparkline', ['points' => $kpi['trend'], 'label' => __('Last 14 days')])
                    @endisset
                </div>
                <p class="ms-kpi__foot">{{ $kpi['foot'] }}</p>
            </article>
        @endforeach
    </section>

    <div class="ms-dash">
        {{-- Upcoming sessions --}}
        <section class="ms-card ms-card--flush ms-dash__wide" aria-labelledby="upcoming-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="upcoming-title">{{ __('Upcoming sessions') }}</h2>
                    <p class="ms-card__sub">{{ __('Seats requested from the public site against each session’s capacity.') }}</p>
                </div>
                <span class="ms-soon-chip" title="{{ __('Arrives in phase :n', ['n' => 3]) }}"><x-icon name="calendar" />{{ __('Managing sessions arrives in phase 3') }}</span>
            </div>
            @if ($upcoming->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="calendar" /></span>
                    <h3>{{ __('No sessions scheduled') }}</h3>
                    <p>{{ __('Dates you schedule will show here, with how many seats are already requested.') }}</p>
                </div>
            @else
                <ul class="ms-sessions">
                    @foreach ($upcoming as $session)
                        @php
                            $start = $session->starts_on->locale(app()->getLocale());
                            $seats = (int) $session->requested_seats;
                            $capacity = (int) $session->capacity;
                            $fill = $capacity > 0 ? min(100, (int) round($seats / $capacity * 100)) : 0;
                            $days = (int) today()->diffInDays($session->starts_on, false);
                        @endphp
                        <li class="ms-sessions__row">
                            <span class="ms-datechip" aria-hidden="true">
                                <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
                                <span class="ms-datechip__day">{{ $start->format('j') }}</span>
                            </span>
                            <div class="ms-sessions__main">
                                <a href="{{ $session->course->url() }}" class="ms-sessions__title" target="_blank" rel="noopener">{{ $session->course->title() }}</a>
                                <p class="ms-sessions__meta">
                                    <span>{{ $session->dateLabel() }}</span>
                                    <span>{{ $session->language->label() }}</span>
                                    <span>{{ $session->placeLabel() }}</span>
                                    @unless ($session->is_public)<span class="ms-badge ms-badge--info">{{ __('Private') }}</span>@endunless
                                </p>
                            </div>
                            <div class="ms-seats" @if ($capacity) title="{{ __(':seats of :capacity seats requested', ['seats' => $seats, 'capacity' => $capacity]) }}" @endif>
                                @if ($capacity)
                                    <span class="ms-seats__text">{!! __(':seats of :capacity seats', ['seats' => '<strong>'.$seats.'</strong>', 'capacity' => $capacity]) !!}</span>
                                    <svg class="ms-meter @if ($fill >= 90) ms-meter--full @elseif ($fill >= 60) ms-meter--warm @endif" viewBox="0 0 100 6" preserveAspectRatio="none" role="meter" aria-valuemin="0" aria-valuemax="{{ $capacity }}" aria-valuenow="{{ $seats }}" aria-label="{{ __('Seats requested') }}"><rect class="ms-meter__track" width="100" height="6" rx="3"/><rect class="ms-meter__fill" width="{{ max($fill, $seats ? 4 : 0) }}" height="6" rx="3"/></svg>
                                @else
                                    <span class="ms-seats__text">{{ trans_choice('{0} No seats requested|{1} 1 seat requested|[2,*] :count seats requested', $seats) }}</span>
                                @endif
                            </div>
                            <span class="ms-sessions__when">
                                @if ($days === 0) {{ __('Today') }}
                                @elseif ($days === 1) {{ __('Tomorrow') }}
                                @else {{ trans_choice('{1} in 1 day|[2,*] in :count days', $days) }}
                                @endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Inbox --}}
        <section class="ms-card ms-card--flush" aria-labelledby="inbox-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="inbox-title">{{ __('Inbox') }}
                        @if ($newInbox)<span class="ms-count">{{ $newInbox }}</span>@endif
                    </h2>
                    <p class="ms-card__sub">{{ __('Seat requests and messages from the public site.') }}</p>
                </div>
            </div>
            @if ($inbox->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="inbox" /></span>
                    <h3>{{ __('All caught up') }}</h3>
                    <p>{{ __('Requests from the “Reserve a seat” and contact forms land here.') }}</p>
                </div>
            @else
                <ul class="ms-inbox">
                    @foreach ($inbox as $item)
                        <li class="ms-inbox__row @if ($item['new']) is-new @endif">
                            <span class="ms-inbox__icon ms-inbox__icon--{{ $item['kind'] }}"><x-icon :name="$item['kind'] === 'registration' ? 'inbox' : 'mail'" /></span>
                            <div class="ms-inbox__main">
                                <p class="ms-inbox__who" dir="auto">
                                    <strong>{{ $item['name'] }}</strong>
                                    @if ($item['company'])<span class="ms-faint">· {{ $item['company'] }}</span>@endif
                                </p>
                                <p class="ms-inbox__what" dir="auto">
                                    @if ($item['kind'] === 'registration')
                                        {{ $item['private'] ? __('Private session') : __('Seat request') }}:
                                    @endif
                                    {{ $item['subject'] }}
                                    @if ($item['detail'])<span class="ms-faint">· {{ $item['detail'] }}</span>@endif
                                </p>
                            </div>
                            <time class="ms-inbox__time" datetime="{{ $item['at']->toIso8601String() }}" title="{{ $item['at']->format('Y-m-d H:i') }}">{{ $item['at']->locale(app()->getLocale())->shortRelativeDiffForHumans() }}</time>
                        </li>
                    @endforeach
                </ul>
                <p class="ms-card__foot">{{ __('Replying, assigning and archiving arrive with the inbox screen in phase 3.') }}</p>
            @endif
        </section>

        {{-- Activity --}}
        <section class="ms-card ms-card--flush" aria-labelledby="activity-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="activity-title">{{ $canAudit ? __('Recent activity') : __('Your recent activity') }}</h2>
                    <p class="ms-card__sub">{{ __('From the audit log, newest first.') }}</p>
                </div>
                @if ($canAudit)
                    <a href="{{ route('admin.audit-log') }}" class="ms-link-arrow">{{ __('Audit log') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a>
                @endif
            </div>
            @if ($activity->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="activity" /></span>
                    <h3>{{ __('Nothing yet') }}</h3>
                </div>
            @else
                <ol class="ms-feed">
                    @foreach ($activity as $log)
                        @include('admin.partials.feed-item', ['log' => $log])
                    @endforeach
                </ol>
            @endif
        </section>

        {{-- Side column: security and shortcuts --}}
        <div class="ms-dash__side">
            @if ($security)
                @php $covered = $security['active'] ? (int) round($security['two_factor'] / $security['active'] * 100) : 100; @endphp
                <section class="ms-card ms-security" aria-labelledby="security-title">
                    <div class="ms-card__head">
                        <h2 class="ms-card__title" id="security-title">{{ __('Sign-in security') }}</h2>
                        @if ($security['locked'] || $security['failed'] >= 5)
                            <span class="ms-status ms-status--warning">{{ __('Check') }}</span>
                        @else
                            <span class="ms-status ms-status--success">{{ __('All good') }}</span>
                        @endif
                    </div>
                    <div class="ms-security__ring">
                        <svg class="ms-ring" viewBox="0 0 120 120" aria-hidden="true">
                            <circle class="ms-ring__track" cx="60" cy="60" r="52"/>
                            <circle class="ms-ring__fill @if ($covered < 100) ms-ring__fill--warm @endif" cx="60" cy="60" r="52" pathLength="100" stroke-dasharray="{{ $covered }} 100"/>
                        </svg>
                        <span class="ms-ring__value"><span class="ms-ltr">{{ $covered }}%</span></span>
                    </div>
                    <p class="ms-security__caption">{{ __(':done of :total active staff use two-step sign-in', ['done' => $security['two_factor'], 'total' => $security['active']]) }}</p>
                    <dl class="ms-minis">
                        <div><dt>{{ __('Failed sign-ins, last 24 hours') }}</dt><dd>{{ $security['failed'] }}</dd></div>
                        <div><dt>{{ __('Locked accounts') }}</dt><dd @if ($security['locked']) class="ms-danger-text" @endif>{{ $security['locked'] }}</dd></div>
                    </dl>
                    <a href="{{ route('admin.staff.index') }}" class="ms-btn ms-btn--outline ms-btn--sm ms-btn--block">{{ __('Manage staff accounts') }}</a>
                </section>
            @endif

            <section class="ms-card" aria-labelledby="shortcuts-card-title">
                <div class="ms-card__head">
                    <h2 class="ms-card__title" id="shortcuts-card-title">{{ __('Quick actions') }}</h2>
                </div>
                <div class="ms-quick">
                    @can('manage-staff')
                        <a href="{{ route('admin.staff.create') }}" class="ms-quick__item"><x-icon name="user-plus" /><span>{{ __('Add a staff member') }}</span></a>
                    @endcan
                    <a href="{{ route('account.security') }}" class="ms-quick__item"><x-icon name="lock" /><span>{{ __('Account security') }}</span></a>
                    @can('view-audit-log')
                        <a href="{{ route('admin.audit-log') }}" class="ms-quick__item"><x-icon name="activity" /><span>{{ __('Audit log') }}</span></a>
                    @endcan
                    <span class="ms-quick__item is-soon" title="{{ __('Arrives in phase :n', ['n' => 3]) }}"><x-icon name="calendar" /><span>{{ __('Schedule a session') }}</span><em>{{ __('Soon') }}</em></span>
                    <span class="ms-quick__item is-soon" title="{{ __('Arrives in phase :n', ['n' => 4]) }}"><x-icon name="file" /><span>{{ __('Upload exam papers') }}</span><em>{{ __('Soon') }}</em></span>
                </div>
                <p class="ms-card__hint"><x-icon name="keyboard" />{!! __('Press :keys anywhere to search or jump.', ['keys' => '<kbd class="ms-kbd" data-mod-key>Ctrl K</kbd>']) !!}</p>
            </section>
        </div>
    </div>
@endsection
