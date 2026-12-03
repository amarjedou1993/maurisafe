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
    $active = collect($filters)->except('when')->filter()->isNotEmpty();
    $grouped = $list->sort === 'date';
    $rows = $sessions->getCollection();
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
        <div class="ms-tabs-row">
            <nav class="ms-tabs" aria-label="{{ __('Filter by date') }}">
                @foreach ($tabs as $value => $label)
                    <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['when' => $value === 'upcoming' ? null : $value, 'page' => null, 'sort' => null, 'dir' => null]) }}"
                        @if ($when === $value) aria-current="page" @endif>
                        {{ $label }} <span class="ms-tabs__count">{{ $counts[$value] }}</span>
                    </a>
                @endforeach
            </nav>
            <a href="{{ route('admin.archive.index', ['type' => 'sessions']) }}" class="ms-tabs-row__link"><x-icon name="archive" />{{ __('Archive') }}</a>
        </div>

        @if (in_array($when, ['past', 'cancelled'], true) && $counts[$when] > 0)
            <div class="ms-hintbar">
                <x-icon name="archive" />
                <p>{{ $when === 'past'
                    ? trans_choice('{1} This finished session can go to the archive to keep the list short.|[2,*] These :count finished sessions can go to the archive to keep the list short.', $counts[$when])
                    : trans_choice('{1} This cancelled session can go to the archive to keep the list short.|[2,*] These :count cancelled sessions can go to the archive to keep the list short.', $counts[$when]) }}</p>
                <form method="POST" action="{{ route('admin.sessions.archive-past') }}">
                    @csrf
                    <input type="hidden" name="when" value="{{ $when }}">
                    <button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="archive" />{{ __('Move all to the archive') }}</button>
                </form>
            </div>
        @endif

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit aria-label="{{ __('Filter sessions') }}">
                @include('admin.partials.list-keep', ['also' => ['when']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Course, place, trainer or reference') }}" aria-label="{{ __('Search sessions') }}">
                </div>
                <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                    @endforeach
                </select>
                <select class="ms-select ms-toolbar__select" name="language" aria-label="{{ __('Language') }}">
                    <option value="">{{ __('Any language') }}</option>
                    @foreach (\App\Enums\TrainingLanguage::offered() as $lang)
                        <option value="{{ $lang->value }}" @selected(($filters['language'] ?? null) === $lang->value)>{{ $lang->label() }}</option>
                    @endforeach
                </select>
                <select class="ms-select ms-toolbar__select" name="visibility" aria-label="{{ __('Visibility') }}">
                    <option value="">{{ __('Public and private') }}</option>
                    <option value="public" @selected(($filters['visibility'] ?? null) === 'public')>{{ __('Public only') }}</option>
                    <option value="private" @selected(($filters['visibility'] ?? null) === 'private')>{{ __('Private only') }}</option>
                </select>
                @include('admin.partials.date-range', ['label' => __('First day between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.sessions.index', $when === 'upcoming' ? [] : ['when' => $when]), 'total' => $sessions->total()])
            </form>

            @if ($sessions->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="calendar" /></span>
                    <h3>{{ $when === 'upcoming' && ! $active ? __('Nothing scheduled') : __('No sessions here') }}</h3>
                    <p>{{ $when === 'upcoming' && ! $active ? __('Schedule a date and, if it is public, it appears on the course page at once.') : __('Try another tab, course or date.') }}</p>
                    @if ($when === 'upcoming' && ! $active)
                        <a href="{{ route('admin.sessions.create') }}" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="plus" />{{ __('Schedule a session') }}</a>
                    @elseif ($active)
                        <a href="{{ route('admin.sessions.index', $when === 'upcoming' ? [] : ['when' => $when]) }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Clear filters') }}</a>
                    @endif
                </div>
            @else
                <table class="ms-table ms-table--people ms-dt ms-dt--sessions">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'date', 'label' => __('Date'), 'class' => 'ms-dt__w-when'])
                            @include('admin.partials.th', ['key' => 'course', 'label' => __('Course')])
                            @include('admin.partials.th', ['key' => 'seats', 'label' => __('Seats'), 'class' => 'ms-dt__hide-md ms-dt__w-seats'])
                            <th scope="col" class="ms-dt__w-status">{{ __('Status') }}</th>
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    @foreach ($grouped ? $rows->groupBy(fn ($s) => $s->starts_on->format('Y-m')) : collect(['' => $rows]) as $month => $group)
                        <tbody>
                            @if ($month !== '')
                                <tr class="ms-dt__group">
                                    <th colspan="5" scope="rowgroup">
                                        <span>{{ \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $month.'-01')->locale(app()->getLocale())->translatedFormat('F Y') }}</span>
                                        <span class="ms-dt__group-count">{{ trans_choice('{1} 1 session|[2,*] :count sessions', $group->count()) }}</span>
                                    </th>
                                </tr>
                            @endif
                            @foreach ($group as $session)
                                @include('admin.sessions._tr')
                            @endforeach
                        </tbody>
                    @endforeach
                </table>
            @endif

            @include('admin.partials.pager', ['page' => $sessions])
        </section>
    </div>
@endsection
