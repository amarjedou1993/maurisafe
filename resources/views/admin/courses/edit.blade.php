@extends('layouts.app')

@section('title', $course->title())

@use('App\Enums\CourseStatus')
@php
    $status = $course->status;
    $title = $course->title();
@endphp

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.courses.index') }}">{{ __('Courses') }}</a></li>
    <li><span aria-current="page">{{ $title }}</span></li>
@endsection

@section('content')
    {{-- Header: what it is, where it stands, what you can do --}}
    <section class="ms-course-head @if ($status === CourseStatus::Archived) is-muted @endif">
        @include('admin.courses._thumb', ['class' => 'ms-thumb--xl'])
        <div class="ms-course-head__main">
            <div class="ms-cluster">
                @include('admin.courses._status')
                @if ($course->accreditation)<span class="ms-badge {{ $course->accreditation->badge() }}">{{ $course->accreditation->label() }}</span>@endif
            </div>
            <h1 class="ms-page__title">{{ $title }}</h1>
            <p class="ms-course-head__url" dir="ltr">
                @if ($course->isLive())
                    <a href="{{ $course->url() }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $course->url()) }}<x-icon name="external" /></a>
                @else
                    <span>{{ preg_replace('#^https?://#', '', $course->url()) }}</span>
                @endif
            </p>
        </div>
        <div class="ms-course-head__actions">
            <a href="{{ $course->url() }}" class="ms-btn ms-btn--outline" target="_blank" rel="noopener">
                <x-icon name="eye" />{{ $course->isLive() ? __('View on the site') : __('Preview') }}
            </a>
            @if ($status === CourseStatus::Published)
                <button type="button" class="ms-btn ms-btn--outline" data-dialog-open="dlg-unpublish"><x-icon name="eye-off" />{{ __('Take off the site') }}</button>
            @elseif ($status === CourseStatus::Draft)
                <button type="button" class="ms-btn ms-btn--primary" data-dialog-open="dlg-publish" @if ($missing) disabled aria-describedby="publish-missing" @endif><x-icon name="globe" />{{ __('Publish') }}</button>
            @else
                <form method="POST" action="{{ route('admin.courses.restore', $course) }}" data-once>@csrf<button type="submit" class="ms-btn ms-btn--primary"><x-icon name="refresh" />{{ __('Restore as draft') }}</button></form>
            @endif
        </div>
    </section>

    @error('publish')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    @if ($status !== CourseStatus::Published && $missing)
        <div class="ms-alert ms-alert--warning" id="publish-missing"><x-icon name="info" />
            <div><strong>{{ __('Before publishing, add:') }}</strong> {{ implode(' · ', $missing) }}</div>
        </div>
    @elseif ($status === CourseStatus::Archived)
        <div class="ms-alert ms-alert--info"><x-icon name="archive" />
            <div>{{ __('Archived: hidden from the public site with all its dates. Restore it to edit and publish it again.') }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.courses.update', $course) }}" enctype="multipart/form-data" class="ms-card ms-admin-form ms-course-form" data-once data-dirty-guard novalidate>
        @csrf
        @method('PUT')
        @include('admin.courses._form')
        <div class="ms-form-actions ms-form-actions--sticky">
            <span class="ms-form-actions__note ms-small ms-faint">
                {{ __('Last saved :time', ['time' => $course->updated_at->locale(app()->getLocale())->diffForHumans()]) }}
            </span>
            <a href="{{ route('admin.courses.index') }}" class="ms-btn ms-btn--ghost">{{ __('Back') }}</a>
            @if ($status === CourseStatus::Draft)
                <button type="submit" name="intent" value="draft" class="ms-btn ms-btn--outline"><x-icon name="check" />{{ __('Save draft') }}</button>
                <button type="submit" name="intent" value="publish" class="ms-btn ms-btn--primary"><x-icon name="globe" />{{ __('Save and publish') }}</button>
            @else
                <button type="submit" name="intent" value="save" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Save changes') }}</button>
            @endif
        </div>
    </form>

    <div class="ms-cols ms-cols--even">
        {{-- Sessions --}}
        <section class="ms-card ms-card--flush" aria-labelledby="sessions-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="sessions-title">{{ __('Sessions') }}</h2>
                    <p class="ms-card__sub">{{ __('Public dates show on the course page by themselves.') }}</p>
                </div>
                <a href="{{ route('admin.sessions.create', ['course' => $course->id]) }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="plus" />{{ __('Schedule') }}</a>
            </div>
            @if ($sessions->isEmpty() && $pastSessions->isEmpty())
                <div class="ms-empty ms-empty--compact">
                    <span class="ms-empty__icon"><x-icon name="calendar" /></span>
                    <h3>{{ __('No dates yet') }}</h3>
                    <p>{{ __('The course page invites visitors to ask for the next date.') }}</p>
                </div>
            @else
                @if ($sessions->isNotEmpty())
                    <ul class="ms-sessions ms-sessions--compact">
                        @foreach ($sessions as $session)
                            @include('admin.sessions._row', ['session' => $session, 'showCourse' => false])
                        @endforeach
                    </ul>
                @endif
                @if ($pastSessions->isNotEmpty())
                    <h3 class="ms-card__subhead">{{ __('Past sessions') }}</h3>
                    <ul class="ms-sessions ms-sessions--compact">
                        @foreach ($pastSessions as $session)
                            @include('admin.sessions._row', ['session' => $session, 'showCourse' => false])
                        @endforeach
                    </ul>
                @endif
                <p class="ms-card__foot"><a href="{{ route('admin.sessions.index', ['course' => $course->id]) }}" class="ms-link-arrow">{{ __('All sessions of this course') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a></p>
            @endif
        </section>

        {{-- History --}}
        <section class="ms-card ms-card--flush" aria-labelledby="history-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="history-title">{{ __('History') }}</h2>
                    <p class="ms-card__sub">{{ __('Every change is kept in the audit log.') }}</p>
                </div>
            </div>
            @include('admin.partials.history', ['history' => $history])
            @if ($status !== CourseStatus::Archived)
                <div class="ms-danger-zone">
                    <div><strong>{{ __('Archive this course') }}</strong><p>{{ __('Hides it and its dates from the site. Nothing is deleted, and :count requests keep their link.', ['count' => $requestCount]) }}</p></div>
                    <button type="button" class="ms-btn ms-btn--danger ms-btn--sm" data-dialog-open="dlg-archive"><x-icon name="archive" />{{ __('Archive') }}</button>
                </div>
            @endif
        </section>
    </div>

    @include('admin.staff._confirm', ['id' => 'dlg-publish', 'tone' => 'primary', 'icon' => 'globe',
        'action' => route('admin.courses.publish', $course),
        'title' => __('Publish “:title”?', ['title' => $title]),
        'body' => __('The course page goes live in English and Arabic, and its public dates appear in the course list. Unsaved changes in the form are not included: save first.'),
        'button' => __('Publish now')])
    @include('admin.staff._confirm', ['id' => 'dlg-unpublish', 'tone' => 'danger', 'icon' => 'eye-off',
        'action' => route('admin.courses.unpublish', $course),
        'title' => __('Take “:title” off the site?', ['title' => $title]),
        'body' => __('The course page and its dates disappear from the public site at once. It goes back to draft, and you can publish it again later.'),
        'button' => __('Take off the site')])
    @include('admin.staff._confirm', ['id' => 'dlg-archive', 'tone' => 'danger', 'icon' => 'archive',
        'action' => route('admin.courses.archive', $course),
        'title' => __('Archive “:title”?', ['title' => $title]),
        'body' => __('It disappears from the public site with all its dates. Its sessions, requests and history are kept, and you can restore it later.'),
        'button' => __('Archive course')])
@endsection
