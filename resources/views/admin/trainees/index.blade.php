@extends('layouts.app')

@section('title', __('Trainees'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><span aria-current="page">{{ __('Trainees') }}</span></li>
@endsection

@php
    $active = collect($filters)->filter()->isNotEmpty();
    $results = [
        'distinction' => __('Passed with distinction'),
        'pass' => __('Passed an exam'),
        'fail' => __('Failed an exam'),
        'pending' => __('Waiting for a result'),
        'absent' => __('Absent from an exam'),
        'none' => __('No exam yet'),
    ];
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Trainees') }}</h1>
            <p class="ms-page__lede">{{ __('Everyone who has taken or is booked on a course, with their results. Private: never shown on the public site.') }}</p>
        </div>
        <a href="{{ route('admin.trainees.create') }}" class="ms-btn ms-btn--primary"><x-icon name="user-plus" />{{ __('Add a trainee') }}</a>
    </header>

    <section class="ms-card ms-card--flush">
        <form method="GET" class="ms-toolbar" role="search" data-auto-submit aria-label="{{ __('Filter trainees') }}">
            @include('admin.partials.list-keep')
            <div class="ms-search">
                <x-icon name="search" />
                <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Name, ID number, company, phone or email') }}" aria-label="{{ __('Search trainees') }}">
            </div>
            <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                <option value="">{{ __('All courses') }}</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                @endforeach
            </select>
            <select class="ms-select ms-toolbar__select" name="result" aria-label="{{ __('Result') }}">
                <option value="">{{ __('Any result') }}</option>
                @foreach ($results as $value => $label)
                    <option value="{{ $value }}" @selected(($filters['result'] ?? null) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($companies->isNotEmpty())
                <select class="ms-select ms-toolbar__select" name="company" aria-label="{{ __('Company') }}">
                    <option value="">{{ __('All companies') }}</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company }}" @selected(($filters['company'] ?? null) === $company)>{{ $company }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
            @include('admin.partials.list-clear', ['clearUrl' => route('admin.trainees.index'), 'total' => $trainees->total()])
        </form>

        @if ($trainees->isEmpty())
            <div class="ms-empty">
                <span class="ms-empty__icon"><x-icon name="users" /></span>
                @if ($active)
                    <h3>{{ __('Nothing matches') }}</h3>
                    <p>{{ __('Try another name, course or result.') }}</p>
                    <a href="{{ route('admin.trainees.index') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Clear filters') }}</a>
                @else
                    <h3>{{ __('No trainees yet') }}</h3>
                    <p>{{ __('Add trainees here, or from a session’s Trainees tab where seat requests turn into trainees in one click.') }}</p>
                    <a href="{{ route('admin.trainees.create') }}" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="user-plus" />{{ __('Add a trainee') }}</a>
                @endif
            </div>
        @else
            <table class="ms-table ms-table--people ms-dt ms-dt--trainees">
                <thead>
                    <tr>
                        @include('admin.partials.th', ['key' => 'name', 'label' => __('Trainee'), 'class' => 'ms-dt__w-person'])
                        <th scope="col" class="ms-dt__hide-md ms-dt__w-id">{{ __('ID number') }}</th>
                        <th scope="col">{{ __('Latest exam') }}</th>
                        <th scope="col" class="ms-dt__w-grade">{{ __('Result') }}</th>
                        @include('admin.partials.th', ['key' => 'added', 'label' => __('Added'), 'class' => 'ms-dt__hide-md ms-dt__w-date'])
                        <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($trainees as $t)
                        @php
                            $attempt = $t->latestAttempt;
                            $exam = $attempt?->examSession;
                            $course = $exam?->courseSession?->course;
                        @endphp
                        <tr class="ms-row-link">
                            <td>
                                <a href="{{ route('admin.trainees.show', $t) }}" class="ms-person">
                                    <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($t->full_name) }}</span>
                                    <span class="ms-person__meta">
                                        <span class="ms-person__name ms-truncate" dir="auto">{{ $t->full_name }}</span>
                                        <span class="ms-person__email" dir="auto">{{ $t->company ?: ($t->job_title ?: ($t->phone ?: __('No company'))) }}</span>
                                    </span>
                                </a>
                            </td>
                            <td data-label="{{ __('ID number') }}" class="ms-dt__hide-md">
                                @if ($t->id_number)
                                    <span class="ms-cell-stack"><span class="ms-mono ms-truncate" dir="ltr">{{ $t->id_number }}</span><span class="ms-small ms-faint">{{ $t->id_type?->label() }}</span></span>
                                @else
                                    <span class="ms-faint">—</span>
                                @endif
                            </td>
                            <td data-label="{{ __('Latest exam') }}" class="ms-dt__main">
                                @if ($exam)
                                    <span class="ms-cell-stack">
                                        <span class="ms-strong ms-truncate" title="{{ $course?->title() }}">{{ $course?->title() ?? __('Deleted course') }}</span>
                                        <span class="ms-dt__meta">
                                            <span>{{ $exam->exam_date->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                                            @if ($t->enrollments_count > 1)<span>{{ trans_choice('{2} 2 courses|[3,*] :count courses', $t->enrollments_count) }}</span>@endif
                                            @if ($attempt->isResit())<span class="ms-badge ms-badge--info">{{ __('Resit') }}</span>@endif
                                        </span>
                                    </span>
                                @elseif ($t->enrollments_count)
                                    <span class="ms-faint ms-small">{{ trans_choice('{1} On 1 session, no exam yet|[2,*] On :count sessions, no exam yet', $t->enrollments_count) }}</span>
                                @else
                                    <span class="ms-faint ms-small">{{ __('Not on a session yet') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('Result') }}">
                                @if ($attempt)@include('admin.trainees._grade', ['attempt' => $attempt])@else<span class="ms-faint">—</span>@endif
                            </td>
                            <td data-label="{{ __('Added') }}" class="ms-dt__hide-md ms-muted ms-small">
                                <time datetime="{{ $t->created_at->toIso8601String() }}">{{ $t->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</time>
                            </td>
                            <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @include('admin.partials.pager', ['page' => $trainees])
    </section>
@endsection
