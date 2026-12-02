@extends('layouts.app')

@section('title', __('Sessions'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><span aria-current="page">{{ __('Sessions') }}</span></li>
@endsection

@php
    $tabs = [
        'upcoming' => __('Upcoming'),
        'past' => __('Past'),
        'cancelled' => __('Cancelled'),
        'all' => __('All'),
    ];
    $keep = array_filter(['course' => $filters['course'] ?? null, 'visibility' => $filters['visibility'] ?? null]);
    $filtered = $keep !== [];
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Sessions') }}</h1>
            <p class="ms-page__lede">{{ __('Dated runs of each course. Public dates of a published course show on the site by themselves, and leave it the day they start.') }}</p>
        </div>
        <a href="{{ route('admin.sessions.create', array_filter(['course' => $filters['course'] ?? null])) }}" class="ms-btn ms-btn--primary"><x-icon name="plus" />{{ __('Schedule a session') }}</a>
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter by date') }}">
            @foreach ($tabs as $value => $label)
                <a class="ms-tabs__tab" href="{{ route('admin.sessions.index', $keep + ($value === 'upcoming' ? [] : ['when' => $value])) }}"
                    @if ($when === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" data-auto-submit aria-label="{{ __('Filter sessions') }}">
                @if ($when !== 'upcoming')<input type="hidden" name="when" value="{{ $when }}">@endif
                <select class="ms-select ms-toolbar__select ms-toolbar__grow" name="course" aria-label="{{ __('Course') }}">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                    @endforeach
                </select>
                <select class="ms-select ms-toolbar__select" name="visibility" aria-label="{{ __('Visibility') }}">
                    <option value="">{{ __('Public and private') }}</option>
                    <option value="public" @selected(($filters['visibility'] ?? null) === 'public')>{{ __('Public only') }}</option>
                    <option value="private" @selected(($filters['visibility'] ?? null) === 'private')>{{ __('Private only') }}</option>
                </select>
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
                @if ($filtered)
                    <a href="{{ route('admin.sessions.index', $when === 'upcoming' ? [] : ['when' => $when]) }}" class="ms-btn ms-btn--ghost"><x-icon name="close" />{{ __('Clear') }}</a>
                @endif
            </form>

            @if ($sessions->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="calendar" /></span>
                    <h3>{{ $when === 'upcoming' ? __('Nothing scheduled') : __('No sessions here') }}</h3>
                    <p>{{ $when === 'upcoming' ? __('Schedule a date and, if it is public, it appears on the course page at once.') : __('Try another tab or course.') }}</p>
                    @if ($when === 'upcoming')
                        <a href="{{ route('admin.sessions.create') }}" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="plus" />{{ __('Schedule a session') }}</a>
                    @endif
                </div>
            @else
                @foreach ($months as $month => $list)
                    <h2 class="ms-month">
                        <span>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month.'-01')->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
                        <span class="ms-month__count">{{ trans_choice('{1} 1 session|[2,*] :count sessions', $list->count()) }}</span>
                    </h2>
                    <ul class="ms-sessions">
                        @foreach ($list as $session)
                            @include('admin.sessions._row')
                        @endforeach
                    </ul>
                @endforeach
            @endif
        </section>
    </div>
@endsection
