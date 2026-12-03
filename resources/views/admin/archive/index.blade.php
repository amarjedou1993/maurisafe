@extends('layouts.app')

@section('title', __('Archive'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><span aria-current="page">{{ __('Archive') }}</span></li>
@endsection

@php
    $tabs = ['courses' => __('Courses'), 'sessions' => __('Sessions')];
    $active = filled($filters['q'] ?? null);
    $other = app()->getLocale() === 'ar' ? 'en' : 'ar';
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Archive') }}</h1>
            <p class="ms-page__lede">{{ __('Courses and sessions taken out of the everyday lists. Nothing here is on the public site. Restore anything you need again; delete only what was never used.') }}</p>
        </div>
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('What to show') }}">
            @foreach ($tabs as $value => $label)
                <a class="ms-tabs__tab" href="{{ route('admin.archive.index', ['type' => $value]) }}" @if ($type === $value) aria-current="page" @endif>
                    <x-icon :name="$value === 'courses' ? 'book' : 'calendar'" />{{ $label }} <span class="ms-tabs__count">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit>
                @include('admin.partials.list-keep', ['also' => ['type']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                        placeholder="{{ $type === 'courses' ? __('Search by title or address') : __('Course, place or reference') }}" aria-label="{{ __('Search the archive') }}">
                </div>
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.archive.index', ['type' => $type]), 'total' => $rows->total()])
            </form>

            @if ($rows->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="archive" /></span>
                    @if ($active)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <a href="{{ route('admin.archive.index', ['type' => $type]) }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Clear filters') }}</a>
                    @elseif ($type === 'courses')
                        <h3>{{ __('No archived courses') }}</h3>
                        <p>{{ __('Archive a course from its page when you stop offering it. It leaves the site and the Courses list, and lands here.') }}</p>
                    @else
                        <h3>{{ __('No archived sessions') }}</h3>
                        <p>{{ __('Finished or cancelled sessions can be moved here from the Sessions list, to keep it short.') }}</p>
                    @endif
                </div>
            @elseif ($type === 'courses')
                <table class="ms-table ms-table--people ms-dt ms-dt--archive">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'title', 'label' => __('Course')])
                            @include('admin.partials.th', ['key' => 'archived', 'label' => __('Archived'), 'class' => 'ms-dt__w-date'])
                            @include('admin.partials.th', ['key' => 'sessions', 'label' => __('Sessions'), 'class' => 'ms-dt__hide-md ms-dt__w-num'])
                            @include('admin.partials.th', ['key' => 'requests', 'label' => __('Requests'), 'class' => 'ms-dt__hide-md ms-dt__w-num'])
                            <th scope="col" class="ms-dt__actions-head ms-dt__w-actions"><span class="ms-visually-hidden">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $course)
                            @php
                                $title = $course->title();
                                $when = $course->archived_at ?? $course->updated_at;
                            @endphp
                            <tr class="is-muted">
                                <td>
                                    <a href="{{ route('admin.courses.edit', $course) }}" class="ms-course-cell">
                                        @include('admin.courses._thumb')
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" title="{{ $title }}">{{ $title }}</span>
                                            <span class="ms-course-cell__meta">
                                                @if ($course->categoryLabel())<span>{{ $course->categoryLabel() }}</span>@endif
                                                <span dir="ltr">/{{ $course->slug }}</span>
                                            </span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Archived') }}" class="ms-muted">
                                    <time datetime="{{ $when->toIso8601String() }}" title="{{ $when->format('Y-m-d H:i') }}">{{ $when->locale(app()->getLocale())->translatedFormat('j M Y') }}</time>
                                </td>
                                <td data-label="{{ __('Sessions') }}" class="ms-dt__hide-md ms-num">{{ $course->sessions_count }}</td>
                                <td data-label="{{ __('Requests') }}" class="ms-dt__hide-md ms-num">{{ $course->registrations_count }}</td>
                                <td class="ms-dt__actions">
                                    <form method="POST" action="{{ route('admin.courses.restore', $course) }}" data-once>
                                        @csrf
                                        <input type="hidden" name="back" value="archive">
                                        <button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="refresh" />{{ __('Restore') }}</button>
                                    </form>
                                    @if ($course->registrations_count === 0)
                                        <button type="button" class="ms-btn ms-btn--ghost ms-btn--sm ms-btn--icon-danger" data-dialog-open="dlg-del-c{{ $course->id }}" aria-label="{{ __('Delete “:title”', ['title' => $title]) }}" title="{{ __('Delete') }}"><x-icon name="trash" /></button>
                                    @else
                                        <span class="ms-btn ms-btn--ghost ms-btn--sm is-disabled" title="{{ __('Has requests, so it is kept') }}" aria-label="{{ __('Cannot be deleted: it has requests') }}"><x-icon name="lock" /></span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @foreach ($rows as $course)
                    @if ($course->registrations_count === 0)
                        @include('admin.staff._confirm', ['id' => 'dlg-del-c'.$course->id, 'tone' => 'danger', 'icon' => 'trash', 'method' => 'DELETE',
                            'action' => route('admin.courses.destroy', $course),
                            'title' => __('Delete “:title”?', ['title' => $course->title()]),
                            'body' => trans_choice('{0} It goes for good. The audit log keeps a record that it existed.|{1} It goes for good, with its 1 session. The audit log keeps a record that it existed.|[2,*] It goes for good, with its :count sessions. The audit log keeps a record that it existed.', $course->sessions_count),
                            'button' => __('Delete course')])
                    @endif
                @endforeach
            @else
                <table class="ms-table ms-table--people ms-dt ms-dt--archive">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'date', 'label' => __('Date'), 'class' => 'ms-dt__w-when'])
                            @include('admin.partials.th', ['key' => 'course', 'label' => __('Course')])
                            @include('admin.partials.th', ['key' => 'requests', 'label' => __('Requests'), 'class' => 'ms-dt__hide-md ms-dt__w-num'])
                            @include('admin.partials.th', ['key' => 'archived', 'label' => __('Archived'), 'class' => 'ms-dt__hide-md ms-dt__w-date'])
                            <th scope="col" class="ms-dt__actions-head ms-dt__w-actions"><span class="ms-visually-hidden">{{ __('Actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $session)
                            @php
                                $start = $session->starts_on->locale(app()->getLocale());
                                $courseArchived = $session->course?->status === \App\Enums\CourseStatus::Archived;
                                $cancelled = $session->status === \App\Enums\SessionStatus::Cancelled;
                            @endphp
                            <tr class="is-muted">
                                <td class="ms-dt__when">
                                    <a href="{{ route('admin.sessions.edit', $session) }}" class="ms-dt__datecell">
                                        <span class="ms-datechip @if ($cancelled) ms-datechip--off @endif" aria-hidden="true">
                                            <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
                                            <span class="ms-datechip__day">{{ $start->format('j') }}</span>
                                        </span>
                                        <span class="ms-person__meta">
                                            <span class="ms-strong ms-truncate">{{ $session->dateLabel() }}</span>
                                            <span class="ms-small ms-faint">{{ $cancelled ? __('Cancelled') : ($session->isPast() || $session->status === \App\Enums\SessionStatus::Completed ? __('Done') : __('Scheduled')) }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Course') }}" class="ms-dt__main">
                                    <span class="ms-person__meta">
                                        <span class="ms-person__name ms-truncate">{{ $session->course?->title() ?? __('Deleted course') }}</span>
                                        <span class="ms-dt__meta">
                                            <span>{{ $session->language->label() }}</span>
                                            <span class="ms-truncate">{{ $session->placeLabel() }}</span>
                                            @if ($courseArchived)<span class="ms-badge">{{ __('Course archived') }}</span>@endif
                                        </span>
                                    </span>
                                </td>
                                <td data-label="{{ __('Requests') }}" class="ms-dt__hide-md ms-num">{{ $session->registrations_count }}</td>
                                <td data-label="{{ __('Archived') }}" class="ms-dt__hide-md ms-muted">
                                    @if ($session->archived_at)
                                        <time datetime="{{ $session->archived_at->toIso8601String() }}">{{ $session->archived_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</time>
                                    @else
                                        <span class="ms-faint">{{ __('With its course') }}</span>
                                    @endif
                                </td>
                                <td class="ms-dt__actions">
                                    @if ($courseArchived)
                                        <a href="{{ route('admin.archive.index', ['type' => 'courses']) }}" class="ms-btn ms-btn--ghost ms-btn--sm" title="{{ __('Restore the course to bring this session back') }}">{{ __('See course') }}</a>
                                    @else
                                        <form method="POST" action="{{ route('admin.sessions.restore', $session) }}" data-once>
                                            @csrf
                                            <button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="refresh" />{{ __('Restore') }}</button>
                                        </form>
                                    @endif
                                    @if ($session->registrations_count === 0)
                                        <button type="button" class="ms-btn ms-btn--ghost ms-btn--sm ms-btn--icon-danger" data-dialog-open="dlg-del-s{{ $session->id }}" aria-label="{{ __('Delete this session') }}" title="{{ __('Delete') }}"><x-icon name="trash" /></button>
                                    @else
                                        <span class="ms-btn ms-btn--ghost ms-btn--sm is-disabled" title="{{ __('Has requests, so it is kept') }}" aria-label="{{ __('Cannot be deleted: it has requests') }}"><x-icon name="lock" /></span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @foreach ($rows as $session)
                    @if ($session->registrations_count === 0)
                        @include('admin.staff._confirm', ['id' => 'dlg-del-s'.$session->id, 'tone' => 'danger', 'icon' => 'trash', 'method' => 'DELETE', 'hidden' => ['back' => 'archive'],
                            'action' => route('admin.sessions.destroy', $session),
                            'title' => __('Delete this session?'),
                            'body' => __(':course, :date. It goes for good. The audit log keeps a record that it existed.', ['course' => $session->course?->title() ?? '', 'date' => $session->dateLabel()]),
                            'button' => __('Delete session')])
                    @endif
                @endforeach
            @endif

            @include('admin.partials.pager', ['page' => $rows])
        </section>
    </div>
@endsection
