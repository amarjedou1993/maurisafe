@extends('layouts.app')

@section('title', __('Reviewer comments'))

@section('crumbs')
    <li><span>{{ __('Inbox') }}</span></li>
    <li><span aria-current="page">{{ __('Reviewer comments') }}</span></li>
@endsection

@php
    $tabs = ['new' => __('New'), 'queries' => __('Queries'), 'all' => __('All')];
    $active = collect($filters)->except('show')->filter()->isNotEmpty();
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Reviewer comments') }}</h1>
            <p class="ms-page__lede">{{ __('What reviewers concluded about passed papers. Open one to see the paper beside it: that marks it as read for the reviewer too.') }}</p>
        </div>
        @can('manage-staff')
            <a href="{{ route('admin.staff.index', ['role' => 'reviewer']) }}" class="ms-btn ms-btn--outline"><x-icon name="users" />{{ __('Reviewers') }}</a>
        @endcan
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter reviews') }}">
            @foreach ($tabs as $value => $label)
                <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['show' => $value === 'new' ? null : $value, 'page' => null]) }}" @if ($show === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count @if ($value === 'new' && $counts['new']) ms-tabs__count--hot @endif">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit aria-label="{{ __('Filter reviews') }}">
                @include('admin.partials.list-keep', ['also' => ['show']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Trainee or words in the comment') }}" aria-label="{{ __('Search reviews') }}">
                </div>
                <select class="ms-select ms-toolbar__select" name="reviewer" aria-label="{{ __('Reviewer') }}">
                    <option value="">{{ __('All reviewers') }}</option>
                    @foreach ($reviewers as $r)
                        <option value="{{ $r->id }}" @selected((int) ($filters['reviewer'] ?? 0) === $r->id)>{{ $r->name }}</option>
                    @endforeach
                </select>
                <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                    @endforeach
                </select>
                @include('admin.partials.date-range', ['label' => __('Saved between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.reviews.index', $show === 'new' ? [] : ['show' => $show]), 'total' => $reviews->total()])
            </form>

            @if ($reviews->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="message" /></span>
                    @if ($active)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <p>{{ __('Try another reviewer, course or date.') }}</p>
                    @elseif ($show === 'new' && $counts['all'])
                        <h3>{{ __('All caught up') }}</h3>
                        <p>{{ __('Every review has been read. New ones appear here, with a count in the menu.') }}</p>
                    @else
                        <h3>{{ __('No reviews yet') }}</h3>
                        <p>{{ __('Add a reviewer under Staff accounts and give them a course. Their reviews of passed papers arrive here.') }}</p>
                    @endif
                </div>
            @else
                <table class="ms-table ms-table--people ms-dt ms-dt--reviews">
                    <thead>
                        <tr>
                            <th scope="col" class="ms-dt__w-person">{{ __('Trainee') }}</th>
                            @include('admin.partials.th', ['key' => 'verdict', 'label' => __('Verdict'), 'class' => 'ms-dt__w-verdict'])
                            <th scope="col">{{ __('Comment') }}</th>
                            <th scope="col" class="ms-dt__hide-md ms-dt__w-who">{{ __('Reviewer') }}</th>
                            @include('admin.partials.th', ['key' => 'saved', 'label' => __('Saved'), 'class' => 'ms-dt__w-date'])
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reviews as $r)
                            @php $a = $r->attempt; $course = $a?->examSession?->courseSession?->course; @endphp
                            <tr class="ms-row-link @unless ($r->read_by_admin_at) is-new @endunless">
                                <td>
                                    <a href="{{ route('admin.results.show', $a) }}#reviews" class="ms-person">
                                        <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($a?->trainee?->full_name) }}</span>
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" dir="auto">@unless ($r->read_by_admin_at)<span class="ms-new-dot" title="{{ __('New') }}"></span>@endunless{{ $a?->trainee?->full_name }}</span>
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
                                        @if ($r->isEdit())<span class="ms-dt__meta"><span><x-icon name="history" />{{ __('Changed, version :n', ['n' => $r->version]) }}</span></span>@endif
                                    </span>
                                </td>
                                <td data-label="{{ __('Reviewer') }}" class="ms-dt__hide-md">
                                    <span class="ms-rv-who">
                                        <span class="ms-avatar ms-avatar--xs ms-avatar--reviewer" aria-hidden="true">{{ $r->reviewer?->initials() }}</span>
                                        <span class="ms-small ms-truncate">{{ $r->reviewer?->name }}</span>
                                    </span>
                                </td>
                                <td data-label="{{ __('Saved') }}" class="ms-muted ms-small">
                                    <time datetime="{{ $r->created_at->toIso8601String() }}" title="{{ $r->created_at->format('Y-m-d H:i') }}">{{ $r->created_at->locale(app()->getLocale())->diffForHumans() }}</time>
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
