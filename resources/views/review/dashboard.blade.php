@extends('layouts.app')

@section('title', __('Overview'))

@php
    $user = auth()->user();
    $first = Str::before($user->name, ' ');
    $now = now()->locale(app()->getLocale());
    $hour = (int) $now->format('G');
    $greeting = $hour < 12 ? __('Good morning, :name', ['name' => $first])
        : ($hour < 18 ? __('Good afternoon, :name', ['name' => $first]) : __('Good evening, :name', ['name' => $first]));
    $done = $counts['total'] ? (int) floor($counts['reviewed'] / $counts['total'] * 100) : 0;
    $start = $next->first(fn ($a) => $a->has_paper);
    $watcher = $user->isSuperAdmin();
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <p class="ms-page__kicker"><time datetime="{{ $now->toDateString() }}">{{ $now->translatedFormat('l j F Y') }}</time></p>
            <h1 class="ms-page__title">{{ $greeting }}</h1>
            <p class="ms-page__lede">
                @if ($watcher)
                    {{ __('You see every passed paper exactly as reviewers do, read-only. Reviews are written by reviewers.') }}
                @elseif ($counts['total'] === 0)
                    {{ __('Nothing is assigned to you yet. Maurisafe will add the courses you review.') }}
                @elseif ($counts['to_review'] > 0)
                    {{ trans_choice('{1} One passed paper is waiting for your review.|[2,*] :count passed papers are waiting for your review.', $counts['to_review']) }}
                @else
                    {{ __('You are all caught up. Every paper assigned to you has your review.') }}
                @endif
            </p>
        </div>
        @if ($start && ! $watcher)
            <a href="{{ route('review.papers.show', $start) }}" class="ms-btn ms-btn--primary"><x-icon name="clipboard" />{{ __('Start reviewing') }}</a>
        @elseif ($counts['total'])
            <a href="{{ route('review.papers.index', ['show' => 'all']) }}" class="ms-btn ms-btn--outline"><x-icon name="list" />{{ __('All papers') }}</a>
        @endif
    </header>

    {{-- Progress --}}
    <section class="ms-rv-hero" aria-labelledby="progress-title">
        <div class="ms-rv-hero__ring">
            <svg class="ms-ring" viewBox="0 0 120 120" aria-hidden="true">
                <circle class="ms-ring__track" cx="60" cy="60" r="52"/>
                <circle class="ms-ring__fill @if ($done < 100) ms-ring__fill--warm @endif" cx="60" cy="60" r="52" pathLength="100" stroke-dasharray="{{ $done }} 100"/>
            </svg>
            <span class="ms-ring__value"><span class="ms-ltr">{{ $done }}%</span></span>
        </div>
        <div class="ms-rv-hero__text">
            <h2 id="progress-title">{{ $watcher ? __('Reviewed so far') : __('Your progress') }}</h2>
            <p>{{ __(':done of :total passed papers reviewed', ['done' => $counts['reviewed'], 'total' => $counts['total']]) }}</p>
        </div>
        <ul class="ms-rv-hero__stats">
            <li>
                <a href="{{ route('review.papers.index') }}" class="ms-rv-stat ms-rv-stat--todo">
                    <span class="ms-rv-stat__icon"><x-icon name="clock" /></span>
                    <span class="ms-rv-stat__value" data-count="{{ $counts['to_review'] }}">{{ $counts['to_review'] }}</span>
                    <span class="ms-rv-stat__label">{{ __('To review') }}</span>
                </a>
            </li>
            <li>
                <a href="{{ route('review.papers.index', ['show' => 'reviewed']) }}" class="ms-rv-stat ms-rv-stat--ok">
                    <span class="ms-rv-stat__icon"><x-icon name="check-circle" /></span>
                    <span class="ms-rv-stat__value" data-count="{{ $counts['approved'] }}">{{ $counts['approved'] }}</span>
                    <span class="ms-rv-stat__label">{{ __('Approved') }}</span>
                </a>
            </li>
            <li>
                <a href="{{ route('review.papers.index', ['show' => 'queries']) }}" class="ms-rv-stat ms-rv-stat--query">
                    <span class="ms-rv-stat__icon"><x-icon name="alert" /></span>
                    <span class="ms-rv-stat__value" data-count="{{ $counts['queries'] }}">{{ $counts['queries'] }}</span>
                    <span class="ms-rv-stat__label">{{ __('Queries raised') }}</span>
                </a>
            </li>
        </ul>
    </section>

    <div class="ms-rv-grid">
        <div class="ms-stack">
        {{-- Up next --}}
        <section class="ms-card ms-card--flush" aria-labelledby="next-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="next-title">{{ __('Up next') }}
                        @if ($counts['to_review'])<span class="ms-count">{{ $counts['to_review'] }}</span>@endif
                    </h2>
                    <p class="ms-card__sub">{{ __('Passed trainees whose papers have no review yet, newest exams first.') }}</p>
                </div>
                <a href="{{ route('review.papers.index') }}" class="ms-link-arrow">{{ __('See all') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a>
            </div>
            @if ($next->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="check-circle" /></span>
                    <h3>{{ $counts['total'] ? __('All caught up') : __('Nothing to review yet') }}</h3>
                    <p>{{ $counts['total'] ? __('New passed papers in your courses appear here as soon as Maurisafe records them.') : __('Once Maurisafe assigns you a course, its passed papers appear here.') }}</p>
                </div>
            @else
                <ul class="ms-rv-queue">
                    @foreach ($next as $a)
                        @php $course = $a->examSession->courseSession?->course; $date = $a->examSession->exam_date->locale(app()->getLocale()); @endphp
                        <li>
                            <a href="{{ route('review.papers.show', $a) }}" class="ms-rv-queue__row">
                                <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($a->trainee->full_name) }}</span>
                                <span class="ms-rv-queue__main">
                                    <strong class="ms-truncate" dir="auto">{{ $a->trainee->full_name }}</strong>
                                    <span class="ms-small ms-faint ms-truncate">{{ $course?->title() }} · {{ $date->translatedFormat('j M Y') }}</span>
                                </span>
                                @include('admin.trainees._grade', ['attempt' => $a])
                                @unless ($a->has_paper)<span class="ms-badge ms-badge--warning">{{ __('Scan not in yet') }}</span>@endunless
                                <x-icon name="chevron-right" class="ms-flip-rtl ms-rv-queue__go" />
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Recent reviews --}}
        <section class="ms-card ms-card--flush" aria-labelledby="recent-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="recent-title">{{ $watcher ? __('Latest reviews') : __('Your latest reviews') }}</h2>
                </div>
                <a href="{{ route('review.reviews.index') }}" class="ms-link-arrow">{{ $watcher ? __('All reviews') : __('My reviews') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a>
            </div>
            @if ($recent->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="message" /></span>
                    <h3>{{ __('No reviews yet') }}</h3>
                    <p>{{ __('Reviews you save show here, with whether the Maurisafe team has read them.') }}</p>
                </div>
            @else
                <ol class="ms-feed">
                    @foreach ($recent as $r)
                        <li class="ms-feed__item">
                            <span class="ms-feed__icon ms-tone--{{ $r->verdict->tone() }}"><x-icon :name="$r->verdict->icon()" /></span>
                            <div class="ms-feed__main">
                                <p class="ms-feed__what"><a href="{{ route('review.papers.show', $r->attempt) }}" class="ms-link-quiet" dir="auto">{{ $r->attempt->trainee?->full_name }}</a></p>
                                <p class="ms-feed__who">{{ $r->verdict->label() }}
                                    @if ($watcher) · {{ $r->reviewer?->name }}@endif
                                    @if ($r->read_by_admin_at) · <span class="ms-yes"><x-icon name="check" />{{ __('Seen by Maurisafe') }}</span>@endif
                                </p>
                            </div>
                            <time class="ms-feed__time" datetime="{{ $r->created_at->toIso8601String() }}" title="{{ $r->created_at->format('Y-m-d H:i') }}">{{ $r->created_at->locale(app()->getLocale())->shortRelativeDiffForHumans() }}</time>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        </div>
        <div class="ms-stack">
        {{-- Assigned courses --}}
        <section class="ms-card ms-card--flush" aria-labelledby="assigned-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="assigned-title">{{ $watcher ? __('What reviewers see') : __('Assigned to you') }}</h2>
                    <p class="ms-card__sub">{{ $watcher ? __('Super admins see every course.') : __('Only these courses and sessions are visible to you.') }}</p>
                </div>
            </div>
            @if ($watcher)
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="shield" /></span>
                    <h3>{{ __('Every passed paper') }}</h3>
                    <p>{{ __('Give reviewers their courses from Staff accounts.') }}</p>
                    <a href="{{ route('admin.staff.index', ['role' => 'reviewer']) }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Reviewers') }}</a>
                </div>
            @elseif ($assignments->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="book" /></span>
                    <h3>{{ __('No courses yet') }}</h3>
                    <p>{{ __('An admin links you to the courses or sessions you review.') }}</p>
                </div>
            @else
                <ul class="ms-rv-assign">
                    @foreach ($assignments as $a)
                        @php $pct = $a->passed_count ? $a->done_count / $a->passed_count * 100 : 0; $complete = $a->passed_count && $a->done_count === $a->passed_count; @endphp
                        <li class="ms-rv-assign__item">
                            <span class="ms-rv-assign__icon @if ($complete) is-done @endif"><x-icon :name="$complete ? 'check' : ($a->isWholeCourse() ? 'book' : 'calendar')" /></span>
                            <div class="ms-rv-assign__main">
                                <a class="ms-strong ms-link-quiet ms-truncate" href="{{ route('review.papers.index', $a->isWholeCourse() ? ['course' => $a->course_id, 'show' => 'all'] : ['session' => $a->course_session_id, 'show' => 'all']) }}">{{ $a->courseModel()?->title() ?? __('Deleted course') }}</a>
                                <span class="ms-small ms-faint">{{ $a->isWholeCourse() ? __('Every session') : __('Session :date', ['date' => $a->session?->dateLabel()]) }}</span>
                                @include('admin.partials.meter', ['percent' => $pct, 'tone' => $complete ? 'success' : 'warning'])
                            </div>
                            <span class="ms-rv-assign__count"><b>{{ $a->done_count }}</b> / {{ $a->passed_count }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Ground rules --}}
        <section class="ms-card ms-rv-rules" aria-labelledby="rules-title">
            <h2 class="ms-card__title" id="rules-title"><x-icon name="shield" />{{ __('Confidential by design') }}</h2>
            <ul class="ms-rv-rules__list">
                <li><x-icon name="eye" /><span>{{ __('Every paper you open is logged with your name and the time.') }}</span></li>
                <li><x-icon name="stamp" /><span>{{ __('Papers show your name as a watermark and cannot be downloaded.') }}</span></li>
                <li><x-icon name="history" /><span>{{ __('Reviews are never deleted. A change saves a new version and keeps the old one.') }}</span></li>
                <li><x-icon name="lock" /><span>{{ $watcher ? __('Reviewers see only passed trainees in the courses assigned to them.') : __('Only passed trainees in your assigned courses are visible to you.') }}</span></li>
            </ul>
        </section>
        </div>
    </div>
@endsection
