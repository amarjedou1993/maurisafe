@extends('layouts.app')

@php
    $course = $session->course;
    $courseTitle = $course?->title() ?? __('Deleted course');
    $start = $session->starts_on->locale(app()->getLocale());
    $exams = $session->examSessions;
    $sitting = $enrollments->filter(fn ($e) => $e->status->sitsExams())->count();
    $capacity = $session->capacity;
@endphp

@section('title', __('Trainees').' · '.$courseTitle.' · '.$session->dateLabel())

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.sessions.index') }}">{{ __('Sessions') }}</a></li>
    <li><a href="{{ route('admin.sessions.edit', $session) }}">{{ $session->dateLabel() }}</a></li>
    <li><span aria-current="page">{{ __('Trainees') }}</span></li>
@endsection

@section('content')
    @error('action')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    <section class="ms-course-head">
        <span class="ms-datechip ms-datechip--lg @if ($session->status === \App\Enums\SessionStatus::Cancelled) ms-datechip--off @endif" aria-hidden="true">
            <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
            <span class="ms-datechip__day">{{ $start->format('j') }}</span>
        </span>
        <div class="ms-course-head__main">
            <div class="ms-cluster">
                <span class="ms-status ms-status--{{ $session->status->tone() }}">{{ $session->status->label() }}</span>
                <span class="ms-badge {{ $session->is_public ? 'ms-badge--success' : 'ms-badge--info' }}">{{ $session->is_public ? __('Public') : __('Private') }}</span>
            </div>
            <h1 class="ms-page__title">{{ $courseTitle }}</h1>
            <p class="ms-muted">{{ $session->dateLabel() }} · {{ $session->language->label() }} · {{ $session->placeLabel() }}
                @if ($session->instructor_name)· {{ $session->instructor_name }}@endif</p>
        </div>
        <div class="ms-course-head__actions">
            <a href="{{ route('admin.trainees.create', ['session' => $session->id]) }}" class="ms-btn ms-btn--outline"><x-icon name="user-plus" />{{ __('New trainee') }}</a>
            @if ($exams->isEmpty())
                <a href="{{ route('admin.exams.create', ['session' => $session->id]) }}" class="ms-btn ms-btn--primary"><x-icon name="award" />{{ __('Set up the exam') }}</a>
            @endif
        </div>
    </section>

    @include('admin.sessions._tabs', ['traineeCount' => $enrollments->count()])

    <div class="ms-cols">
        <div class="ms-stack">
            {{-- Exams of this session --}}
            @foreach ($exams as $exam)
                @php
                    $examAttempts = $attempts->flatten()->where('exam_session_id', $exam->id);
                    $marked = $examAttempts->filter(fn ($a) => $a->result->isMarked())->count();
                    $papers = $examAttempts->filter(fn ($a) => $a->currentPaper)->count();
                    $total = $examAttempts->count();
                @endphp
                <a href="{{ route('admin.exams.show', $exam) }}" class="ms-exam-card">
                    <span class="ms-exam-card__icon"><x-icon name="award" /></span>
                    <span class="ms-exam-card__main">
                        <strong>{{ $exam->name() }} · {{ $exam->exam_date->locale(app()->getLocale())->translatedFormat('j M Y') }}</strong>
                        <span class="ms-small ms-faint">{{ $exam->rulesLabel() }}</span>
                    </span>
                    <span class="ms-exam-card__progress">
                        <span class="ms-small"><b>{{ $marked }}</b>/{{ $total }} {{ __('marked') }} · <b>{{ $papers }}</b>/{{ $total }} {{ __('papers') }}</span>
                        @include('admin.partials.meter', ['percent' => $total ? $marked / $total * 100 : 0, 'tone' => $total && $marked === $total ? 'success' : 'warning'])
                    </span>
                    <span class="ms-link-arrow">{{ $marked === $total && $total ? __('View results') : __('Enter results') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></span>
                </a>
            @endforeach

            <section class="ms-card ms-card--flush" aria-labelledby="list-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="list-title">{{ __('Trainee list') }} <span class="ms-tabs__count">{{ $enrollments->count() }}</span></h2>
                        <p class="ms-card__sub">
                            @if ($capacity)
                                {{ trans_choice('{0} No one expected yet, :capacity seats.|{1} 1 trainee expected, :capacity seats.|[2,*] :count trainees expected, :capacity seats.', $sitting, ['capacity' => $capacity]) }}
                            @else
                                {{ trans_choice('{0} No one expected yet.|{1} 1 trainee expected.|[2,*] :count trainees expected.', $sitting) }}
                            @endif
                        </p>
                    </div>
                </div>

                @if ($enrollments->isEmpty())
                    <div class="ms-empty ms-empty--compact">
                        <span class="ms-empty__icon"><x-icon name="users" /></span>
                        <h3>{{ __('No trainees on the list yet') }}</h3>
                        <p>{{ __('Add seat requests from the side, find someone already on record, or add a new trainee.') }}</p>
                    </div>
                @else
                    <table class="ms-table ms-table--people ms-dt ms-dt--roster">
                        <thead>
                            <tr>
                                <th scope="col" class="ms-dt__w-person">{{ __('Trainee') }}</th>
                                <th scope="col" class="ms-dt__w-attend">{{ __('Attendance') }}</th>
                                <th scope="col">{{ $exams->count() > 1 ? __('Results') : __('Result') }}</th>
                                <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Actions') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($enrollments as $enrollment)
                                @php
                                    $t = $enrollment->trainee;
                                    $mine = $attempts->get($t->id, collect());
                                    $off = ! $enrollment->status->sitsExams();
                                @endphp
                                <tr id="t-{{ $t->ulid }}" class="@if ($off) is-muted @endif">
                                    <td>
                                        <a href="{{ route('admin.trainees.show', $t) }}" class="ms-person">
                                            <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($t->full_name) }}</span>
                                            <span class="ms-person__meta">
                                                <span class="ms-person__name ms-truncate" dir="auto">{{ $t->full_name }}</span>
                                                <span class="ms-person__email" dir="auto">{{ $t->company ?: ($t->id_number ?: $t->phone) }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td data-label="{{ __('Attendance') }}">
                                        <form method="POST" action="{{ route('admin.enrollments.update', $enrollment) }}" class="ms-inline-form" data-auto-submit>
                                            @csrf
                                            @method('PUT')
                                            <label class="ms-visually-hidden" for="att-{{ $enrollment->id }}">{{ __('Attendance of :name', ['name' => $t->full_name]) }}</label>
                                            <select class="ms-select ms-select--sm ms-select--status ms-tone--{{ $enrollment->status->tone() }}" id="att-{{ $enrollment->id }}" name="status">
                                                @foreach (\App\Enums\EnrollmentStatus::cases() as $case)
                                                    <option value="{{ $case->value }}" @selected($enrollment->status === $case)>{{ $case->label() }}</option>
                                                @endforeach
                                            </select>
                                            <noscript><button type="submit" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Save') }}</button></noscript>
                                        </form>
                                    </td>
                                    <td data-label="{{ $exams->count() > 1 ? __('Results') : __('Result') }}">
                                        @if ($mine->isEmpty())
                                            <span class="ms-faint ms-small">{{ $exams->isEmpty() ? __('No exam yet') : '—' }}</span>
                                        @else
                                            <span class="ms-cluster ms-cluster--tight">
                                                @foreach ($mine as $attempt)
                                                    <a href="{{ route('admin.results.show', $attempt) }}" class="ms-link-quiet">@include('admin.trainees._grade', ['attempt' => $attempt])</a>
                                                @endforeach
                                            </span>
                                        @endif
                                    </td>
                                    <td class="ms-dt__actions">
                                        <form method="POST" action="{{ route('admin.enrollments.destroy', $enrollment) }}" data-once>
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ms-btn ms-btn--ghost ms-btn--sm ms-btn--icon-danger" title="{{ __('Take off the list') }}" aria-label="{{ __('Take :name off the list', ['name' => $t->full_name]) }}"><x-icon name="close" /></button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <div class="ms-stack ms-cols__aside">
            {{-- Find someone on record --}}
            <section class="ms-card" aria-labelledby="find-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="find-title">{{ __('Add a trainee') }}</h2>
                        <p class="ms-card__sub">{{ __('Search people already on record first, so nobody is added twice.') }}</p>
                    </div>
                </div>
                <form method="GET" action="{{ route('admin.sessions.trainees', $session) }}#find-title" class="ms-search" role="search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="find" value="{{ $term }}" minlength="2" placeholder="{{ __('Name, ID number or phone') }}" aria-label="{{ __('Find a trainee') }}">
                </form>
                @if ($term !== '')
                    @if ($matches->isEmpty())
                        <p class="ms-small ms-faint ms-find__none">{{ mb_strlen($term) < 2 ? __('Type at least 2 letters.') : __('Nobody on record matches “:term”.', ['term' => $term]) }}</p>
                    @else
                        <ul class="ms-find">
                            @foreach ($matches as $m)
                                <li>
                                    <span class="ms-avatar ms-avatar--sm ms-avatar--trainee" aria-hidden="true">{{ name_initials($m->full_name) }}</span>
                                    <span class="ms-find__main">
                                        <strong dir="auto">{{ $m->full_name }}</strong>
                                        <span class="ms-small ms-faint" dir="auto">{{ collect([$m->company, $m->id_number])->filter()->join(' · ') ?: $m->phone }}</span>
                                    </span>
                                    <form method="POST" action="{{ route('admin.sessions.trainees.store', $session) }}" data-once>
                                        @csrf
                                        <input type="hidden" name="trainee" value="{{ $m->ulid }}">
                                        <button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="plus" />{{ __('Add') }}</button>
                                    </form>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endif
                <a href="{{ route('admin.trainees.create', ['session' => $session->id]) }}" class="ms-btn ms-btn--ghost ms-btn--block ms-find__new"><x-icon name="user-plus" />{{ __('Someone new? Add a new trainee') }}</a>
            </section>

            {{-- Seat requests not on the list yet --}}
            <section class="ms-card ms-card--flush" aria-labelledby="req-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="req-title">{{ __('From seat requests') }}</h2>
                        <p class="ms-card__sub">{{ __('People who asked for this session on the site. Adding them marks the request Enrolled.') }}</p>
                    </div>
                </div>
                @if ($requests->isEmpty())
                    <div class="ms-empty ms-empty--compact"><span class="ms-empty__icon"><x-icon name="inbox" /></span><h3>{{ __('Nothing waiting') }}</h3></div>
                @else
                    <ul class="ms-find ms-find--flush">
                        @foreach ($requests as $r)
                            <li>
                                <span class="ms-avatar ms-avatar--sm ms-avatar--guest" aria-hidden="true">{{ name_initials($r->full_name) }}</span>
                                <span class="ms-find__main">
                                    <a href="{{ route('admin.registrations.show', $r) }}" class="ms-link-quiet"><strong dir="auto">{{ $r->full_name }}</strong></a>
                                    <span class="ms-small ms-faint"><span class="ms-status ms-status--{{ $r->status->tone() }}">{{ $r->status->label() }}</span>@if ($r->participants > 1) · {{ trans_choice('{1} 1 person|[2,*] :count people', $r->participants) }}@endif</span>
                                </span>
                                <form method="POST" action="{{ route('admin.sessions.trainees.from-request', [$session, $r]) }}" data-once>
                                    @csrf
                                    <button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="plus" />{{ __('Add') }}</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                    @if ($requests->contains(fn ($r) => $r->participants > 1))
                        <p class="ms-card__foot">{{ __('A request for several people adds only the person who asked. Add the others as new trainees.') }}</p>
                    @endif
                @endif
            </section>
        </div>
    </div>
@endsection
