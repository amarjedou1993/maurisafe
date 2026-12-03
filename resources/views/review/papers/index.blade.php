@extends('layouts.app')

@section('title', __('Papers to review'))

@section('crumbs')
    <li><span aria-current="page">{{ __('Papers to review') }}</span></li>
@endsection

@php
    $watcher = auth()->user()->isSuperAdmin();
    $tabs = [
        'to_review' => [__('To review'), 'clock'],
        'reviewed' => [__('Approved'), 'check-circle'],
        'queries' => [__('Queries'), 'alert'],
        'all' => [__('All'), 'list'],
    ];
    $active = collect($filters)->except('show')->filter()->isNotEmpty();
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Papers to review') }}</h1>
            <p class="ms-page__lede">{{ $watcher
                ? __('Every passed trainee and their scanned paper, as reviewers see them. Read-only for super admins.')
                : __('Passed trainees in the courses assigned to you. Open a paper, check it supports the pass, then approve it or raise a query.') }}</p>
        </div>
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter papers') }}">
            @foreach ($tabs as $value => [$label, $icon])
                <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['show' => $value === 'to_review' ? null : $value, 'page' => null]) }}" @if ($show === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count @if ($value === 'to_review' && $counts['to_review']) ms-tabs__count--hot @endif">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit aria-label="{{ __('Filter papers') }}">
                @include('admin.partials.list-keep', ['also' => ['show']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Trainee, company, certificate or reference') }}" aria-label="{{ __('Search papers') }}">
                </div>
                @if ($courses->count() > 1)
                    <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                        <option value="">{{ __('All courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                        @endforeach
                    </select>
                @endif
                @if ($sessions->count() > 1)
                    <select class="ms-select ms-toolbar__select" name="session" aria-label="{{ __('Session') }}">
                        <option value="">{{ __('All sessions') }}</option>
                        @foreach ($sessions as $s)
                            <option value="{{ $s->id }}" @selected((int) ($filters['session'] ?? 0) === $s->id)>{{ Str::limit($s->course?->title(), 28) }} · {{ $s->dateLabel() }}</option>
                        @endforeach
                    </select>
                @endif
                @include('admin.partials.date-range', ['label' => __('Exam date between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('review.papers.index', $show === 'to_review' ? [] : ['show' => $show]), 'total' => $attempts->total()])
            </form>

            @if ($attempts->isEmpty())
                <div class="ms-empty">
                    @if ($active)
                        <span class="ms-empty__icon"><x-icon name="search" /></span>
                        <h3>{{ __('Nothing matches') }}</h3>
                        <p>{{ __('Try another name, course or date.') }}</p>
                    @elseif ($show === 'to_review' && $counts['all'] > 0)
                        <span class="ms-empty__icon ms-empty__icon--ok"><x-icon name="check-circle" /></span>
                        <h3>{{ __('All caught up') }}</h3>
                        <p>{{ __('Every passed paper here has a review. New ones appear as soon as Maurisafe records them.') }}</p>
                        <a href="{{ route('review.papers.index', ['show' => 'all']) }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('See all papers') }}</a>
                    @elseif ($counts['all'] === 0)
                        <span class="ms-empty__icon"><x-icon name="clipboard" /></span>
                        <h3>{{ __('Nothing to review yet') }}</h3>
                        <p>{{ __('Once Maurisafe assigns you a course and records its passed trainees, their papers appear here.') }}</p>
                    @else
                        <span class="ms-empty__icon"><x-icon name="clipboard" /></span>
                        <h3>{{ __('None here') }}</h3>
                    @endif
                </div>
            @else
                <table class="ms-table ms-table--people ms-dt ms-dt--review">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'name', 'label' => __('Trainee'), 'class' => 'ms-dt__w-person'])
                            @include('admin.partials.th', ['key' => 'course', 'label' => __('Course and exam')])
                            @include('admin.partials.th', ['key' => 'score', 'label' => __('Result'), 'class' => 'ms-dt__w-grade'])
                            <th scope="col" class="ms-dt__w-paper ms-dt__hide-md">{{ __('Paper') }}</th>
                            <th scope="col" class="ms-dt__w-verdict">{{ $watcher ? __('Review') : __('Your review') }}</th>
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attempts as $a)
                            @php
                                $exam = $a->examSession;
                                $session = $exam->courseSession;
                                $date = $exam->exam_date->locale(app()->getLocale());
                            @endphp
                            <tr class="ms-row-link @if ($a->my_verdict) is-done @endif">
                                <td>
                                    <a href="{{ route('review.papers.show', $a) }}" class="ms-person">
                                        <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($a->trainee->full_name) }}</span>
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" dir="auto">{{ $a->trainee->full_name }}</span>
                                            <span class="ms-person__email" dir="auto">{{ $a->trainee->company ?: ($a->trainee->job_title ?: __('No company')) }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Course and exam') }}" class="ms-dt__main">
                                    <span class="ms-cell-stack">
                                        <span class="ms-strong ms-truncate" title="{{ $session?->course?->title() }}">{{ $session?->course?->title() ?? __('Deleted course') }}</span>
                                        <span class="ms-dt__meta">
                                            <span>{{ $exam->name() }}, {{ $date->translatedFormat('j M Y') }}</span>
                                            @if ($session?->reference)<span class="ms-mono" dir="ltr">{{ $session->reference }}</span>@endif
                                            @if ($a->isResit())<span class="ms-badge ms-badge--info">{{ __('Resit') }}</span>@endif
                                        </span>
                                    </span>
                                </td>
                                <td data-label="{{ __('Result') }}">@include('admin.trainees._grade', ['attempt' => $a])</td>
                                <td data-label="{{ __('Paper') }}" class="ms-dt__hide-md">
                                    @if ($a->has_paper)
                                        <span class="ms-yes ms-small"><x-icon name="file" />{{ __('Scanned') }}</span>
                                    @else
                                        <span class="ms-faint ms-small">{{ __('Not in yet') }}</span>
                                    @endif
                                </td>
                                <td data-label="{{ $watcher ? __('Review') : __('Your review') }}">
                                    <span class="ms-cell-stack">
                                        @include('review.partials.verdict', ['verdict' => $a->my_verdict])
                                        @if ($a->my_reviewed_at)
                                            <time class="ms-small ms-faint" datetime="{{ \Illuminate\Support\Carbon::parse($a->my_reviewed_at)->toIso8601String() }}">{{ \Illuminate\Support\Carbon::parse($a->my_reviewed_at)->locale(app()->getLocale())->diffForHumans() }}</time>
                                        @endif
                                    </span>
                                </td>
                                <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @include('admin.partials.pager', ['page' => $attempts])
        </section>
    </div>
@endsection
