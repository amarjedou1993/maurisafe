@extends('layouts.app')

@php
    $watcher = auth()->user()->isSuperAdmin();
    $title = $watcher ? __('All reviews') : __('My reviews');
    $active = collect($filters)->filter()->isNotEmpty();
@endphp

@section('title', $title)

@section('crumbs')
    <li><span aria-current="page">{{ $title }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ $title }}</h1>
            <p class="ms-page__lede">{{ $watcher
                ? __('Every review in force, from every reviewer. Earlier versions are kept on each paper.')
                : __('Every review you have saved, in its latest version. Open one to change it: the earlier version is kept.') }}</p>
        </div>
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter reviews') }}">
            <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['verdict' => null, 'page' => null]) }}" @if (empty($filters['verdict'])) aria-current="page" @endif>
                {{ __('All') }} <span class="ms-tabs__count">{{ $counts['all'] }}</span>
            </a>
            @foreach (\App\Enums\ReviewVerdict::cases() as $v)
                <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['verdict' => $v->value, 'page' => null]) }}" @if (($filters['verdict'] ?? null) === $v->value) aria-current="page" @endif>
                    {{ $v === \App\Enums\ReviewVerdict::Approved ? __('Approved') : __('Queries') }} <span class="ms-tabs__count">{{ $counts[$v->value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit aria-label="{{ __('Filter reviews') }}">
                @include('admin.partials.list-keep', ['also' => ['verdict']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Trainee or words in the comment') }}" aria-label="{{ __('Search reviews') }}">
                </div>
                @if ($courses->count() > 1)
                    <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                        <option value="">{{ __('All courses') }}</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                        @endforeach
                    </select>
                @endif
                @include('admin.partials.date-range', ['label' => __('Saved between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('review.reviews.index'), 'total' => $reviews->total()])
            </form>

            @if ($reviews->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="message" /></span>
                    @if ($active)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <p>{{ __('Try another name, word or date.') }}</p>
                    @else
                        <h3>{{ __('No reviews yet') }}</h3>
                        <p>{{ __('Open a paper from Papers to review, then approve it or raise a query.') }}</p>
                        <a href="{{ route('review.papers.index') }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="clipboard" />{{ __('Papers to review') }}</a>
                    @endif
                </div>
            @else
                <table class="ms-table ms-table--people ms-dt ms-dt--reviews">
                    <thead>
                        <tr>
                            <th scope="col" class="ms-dt__w-person">{{ __('Trainee') }}</th>
                            @include('admin.partials.th', ['key' => 'verdict', 'label' => __('Verdict'), 'class' => 'ms-dt__w-verdict'])
                            <th scope="col">{{ __('Comment') }}</th>
                            @if ($watcher)<th scope="col" class="ms-dt__hide-md ms-dt__w-who">{{ __('Reviewer') }}</th>@endif
                            @include('admin.partials.th', ['key' => 'saved', 'label' => __('Saved'), 'class' => 'ms-dt__w-date'])
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reviews as $r)
                            @php $a = $r->attempt; $course = $a?->examSession?->courseSession?->course; @endphp
                            <tr class="ms-row-link">
                                <td>
                                    <a href="{{ route('review.papers.show', $a) }}" class="ms-person">
                                        <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($a?->trainee?->full_name) }}</span>
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" dir="auto">{{ $a?->trainee?->full_name }}</span>
                                            <span class="ms-person__email ms-truncate">{{ $course?->title() }} · {{ $a?->examSession?->exam_date->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Verdict') }}">@include('review.partials.verdict', ['verdict' => $r->verdict])</td>
                                <td data-label="{{ __('Comment') }}" class="ms-dt__main">
                                    <span class="ms-cell-stack">
                                        @if ($r->body)
                                            <span class="ms-rv-excerpt" dir="auto">{{ Str::limit($r->body, 140) }}</span>
                                        @else
                                            <span class="ms-faint ms-small">{{ __('No comment') }}</span>
                                        @endif
                                        <span class="ms-dt__meta">
                                            @if ($r->isEdit())<span><x-icon name="history" />{{ __('Version :n', ['n' => $r->version]) }}</span>@endif
                                            @if ($r->read_by_admin_at)
                                                <span class="ms-yes"><x-icon name="check" />{{ __('Seen by Maurisafe') }}</span>
                                            @else
                                                <span>{{ __('Not read yet') }}</span>
                                            @endif
                                        </span>
                                    </span>
                                </td>
                                @if ($watcher)<td data-label="{{ __('Reviewer') }}" class="ms-dt__hide-md ms-small">{{ $r->reviewer?->name }}</td>@endif
                                <td data-label="{{ __('Saved') }}" class="ms-muted ms-small">
                                    <time datetime="{{ $r->created_at->toIso8601String() }}" title="{{ $r->created_at->format('Y-m-d H:i') }}">{{ $r->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</time>
                                </td>
                                <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @include('admin.partials.pager', ['page' => $reviews])
        </section>
    </div>
@endsection
