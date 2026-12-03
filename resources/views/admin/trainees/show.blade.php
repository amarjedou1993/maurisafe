@extends('layouts.app')

@section('title', $trainee->full_name)

@php
    $t = $trainee;
    $deletable = $attempts->flatten()->every(fn ($a) => ! $a->result->isMarked() && ! $a->currentPaper);
@endphp

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.trainees.index') }}">{{ __('Trainees') }}</a></li>
    <li><span aria-current="page" dir="auto">{{ $t->full_name }}</span></li>
@endsection

@section('content')
    @error('action')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    <section class="ms-profile">
        <span class="ms-avatar ms-avatar--xl ms-avatar--trainee" aria-hidden="true">{{ name_initials($t->full_name) }}</span>
        <div class="ms-profile__main">
            <div class="ms-cluster">
                <span class="ms-badge ms-badge--dot">{{ __('Trainee') }}</span>
                @if ($stats['distinctions'])
                    <span class="ms-badge ms-badge--accent"><x-icon name="award" />{{ trans_choice('{1} Distinction|[2,*] :count distinctions', $stats['distinctions']) }}</span>
                @endif
            </div>
            <h1 class="ms-page__title" dir="auto">{{ $t->full_name }}</h1>
            <p class="ms-profile__email">
                @if ($t->job_title)<span dir="auto">{{ $t->job_title }}</span>@endif
                @if ($t->job_title && $t->company) · @endif
                @if ($t->company)<a href="{{ route('admin.trainees.index', ['company' => $t->company]) }}" class="ms-link-quiet" dir="auto">{{ $t->company }}</a>@endif
                @if (! $t->job_title && ! $t->company)<span class="ms-faint">{{ __('No company on record') }}</span>@endif
            </p>
            <dl class="ms-profile__stats">
                <div><dt>{{ __('Sessions') }}</dt><dd>{{ $stats['courses'] }}</dd></div>
                <div><dt>{{ __('Exams passed') }}</dt><dd>{{ $stats['passed'] }}</dd></div>
                <div><dt>{{ __('Distinctions') }}</dt><dd>{{ $stats['distinctions'] }}</dd></div>
            </dl>
        </div>
        <div class="ms-profile__side">
            @include('admin.partials.contact-actions', ['digits' => $t->phoneDigits(), 'email' => $t->email])
            <a href="{{ route('admin.trainees.edit', $t) }}" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="pencil" />{{ __('Edit details') }}</a>
        </div>
    </section>

    <div class="ms-cols">
        <div class="ms-stack">
            <section class="ms-card ms-card--flush" aria-labelledby="record-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="record-title">{{ __('Training record') }}</h2>
                        <p class="ms-card__sub">{{ __('Every session they were on, newest first, with each exam result and paper.') }}</p>
                    </div>
                </div>

                @if ($t->enrollments->isEmpty())
                    <div class="ms-empty ms-empty--compact">
                        <span class="ms-empty__icon"><x-icon name="calendar" /></span>
                        <h3>{{ __('Not on a session yet') }}</h3>
                        <p>{{ __('Add them to a session with “Put on a session”. Their exams appear here.') }}</p>
                    </div>
                @else
                    <ol class="ms-record">
                        @foreach ($t->enrollments as $enrollment)
                            @php
                                $session = $enrollment->session;
                                $start = $session->starts_on->locale(app()->getLocale());
                                $sessionAttempts = $attempts->get($session->id, collect());
                            @endphp
                            <li class="ms-record__item">
                                <div class="ms-record__head">
                                    <span class="ms-datechip @if ($enrollment->status === \App\Enums\EnrollmentStatus::Cancelled) ms-datechip--off @endif" aria-hidden="true">
                                        <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
                                        <span class="ms-datechip__day">{{ $start->format('j') }}</span>
                                    </span>
                                    <div class="ms-record__titles">
                                        <a href="{{ route('admin.sessions.trainees', $session) }}" class="ms-record__course">{{ $session->course?->title() ?? __('Deleted course') }}</a>
                                        <span class="ms-dt__meta">
                                            <span>{{ $session->dateLabel() }}</span>
                                            <span>{{ $session->language->label() }}</span>
                                            <span>{{ $session->placeLabel() }}</span>
                                        </span>
                                    </div>
                                    <span class="ms-status ms-status--{{ $enrollment->status->tone() }}">{{ $enrollment->status->label() }}</span>
                                </div>

                                @if ($sessionAttempts->isEmpty())
                                    <p class="ms-record__none"><x-icon name="info" />{{ __('No exam set up for this session yet.') }}</p>
                                @else
                                    <ul class="ms-record__exams">
                                        @foreach ($sessionAttempts as $attempt)
                                            @php $exam = $attempt->examSession; @endphp
                                            <li>
                                                <a href="{{ route('admin.results.show', $attempt) }}" class="ms-exam-line">
                                                    <span class="ms-exam-line__icon ms-tone--{{ $attempt->with_distinction ? 'accent' : $attempt->result->tone() }}"><x-icon :name="$attempt->with_distinction ? 'award' : $attempt->result->icon()" /></span>
                                                    <span class="ms-exam-line__main">
                                                        <strong>{{ $exam->name() }}</strong>
                                                        <span class="ms-small ms-faint">{{ $exam->exam_date->locale(app()->getLocale())->translatedFormat('j M Y') }}@if ($attempt->isResit()) · {{ __('Resit') }}@endif @if ($attempt->certificate_number) · {{ __('Certificate') }} <span class="ms-mono" dir="ltr">{{ $attempt->certificate_number }}</span>@endif</span>
                                                    </span>
                                                    @if ($attempt->percent() !== null)
                                                        <span class="ms-exam-line__meter" title="{{ $attempt->percent() }}%">@include('admin.partials.meter', ['percent' => $attempt->percent(), 'tone' => $attempt->result->tone(), 'pass' => $exam->pass_percent])</span>
                                                    @endif
                                                    @include('admin.trainees._grade', ['attempt' => $attempt])
                                                    <span class="ms-exam-line__paper" title="{{ $attempt->currentPaper ? __('Paper uploaded') : __('No paper yet') }}">
                                                        <x-icon name="file" class="{{ $attempt->currentPaper ? 'is-on' : '' }}" /><span class="ms-visually-hidden">{{ $attempt->currentPaper ? __('Paper uploaded') : __('No paper yet') }}</span>
                                                    </span>
                                                    <x-icon name="chevron-right" class="ms-flip-rtl ms-exam-line__arrow" />
                                                </a>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            <section class="ms-card ms-card--flush" aria-labelledby="hist-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="hist-title">{{ __('History') }}</h2></div>
                @include('admin.partials.history', ['history' => $history])
            </section>
        </div>

        <div class="ms-stack ms-cols__aside">
            <section class="ms-card" aria-labelledby="enrol-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="enrol-title">{{ __('Put on a session') }}</h2>
                        <p class="ms-card__sub">{{ __('They join its list and its exams.') }}</p>
                    </div>
                </div>
                @if ($sessions->isEmpty())
                    <p class="ms-small ms-faint">{{ __('No open sessions to add them to.') }} <a href="{{ route('admin.sessions.create') }}">{{ __('Schedule a session') }}</a></p>
                @else
                    <form method="POST" action="{{ route('admin.trainees.enrol', $t) }}" class="ms-stack ms-stack--sm" data-once>
                        @csrf
                        <label class="ms-visually-hidden" for="course_session_id">{{ __('Session') }}</label>
                        <select class="ms-select" id="course_session_id" name="course_session_id" required>
                            <option value="">{{ __('Choose a session') }}</option>
                            @foreach ($sessions->groupBy(fn ($s) => $s->starts_on->lt(today()) ? 'past' : 'next') as $when => $group)
                                <optgroup label="{{ $when === 'past' ? __('Recent') : __('Upcoming') }}">
                                    @foreach ($group as $s)
                                        <option value="{{ $s->id }}">{{ $s->dateLabel() }} · {{ $s->course?->title() }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        <x-field-error name="course_session_id" />
                        <button type="submit" class="ms-btn ms-btn--primary ms-btn--block"><x-icon name="plus" />{{ __('Add to session') }}</button>
                    </form>
                @endif
            </section>

            <section class="ms-card ms-card--flush" aria-labelledby="details-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="details-title">{{ __('Details') }}</h2></div>
                <dl class="ms-dl ms-card__body">
                    <div><dt>{{ __('ID document') }}</dt><dd>@if ($t->id_number)<span class="ms-mono" dir="ltr">{{ $t->id_number }}</span> <span class="ms-faint">{{ $t->id_type?->label() }}</span>@else<span class="ms-faint">{{ __('Not given') }}</span>@endif</dd></div>
                    <div><dt>{{ __('Date of birth') }}</dt><dd>@if ($t->date_of_birth){{ $t->date_of_birth->locale(app()->getLocale())->translatedFormat('j F Y') }} <span class="ms-faint">· {{ trans_choice('{1} 1 year old|[2,*] :count years old', $t->date_of_birth->age) }}</span>@else<span class="ms-faint">{{ __('Not given') }}</span>@endif</dd></div>
                    <div><dt>{{ __('Nationality') }}</dt><dd dir="auto">{{ $t->nationality ? __($t->nationality) : '—' }}</dd></div>
                    <div><dt>{{ __('Phone') }}</dt><dd>@if ($t->phone)<span dir="ltr">{{ $t->phone }}</span>@else<span class="ms-faint">—</span>@endif</dd></div>
                    <div><dt>{{ __('Email') }}</dt><dd>@if ($t->email)<span dir="ltr" class="ms-truncate">{{ $t->email }}</span>@else<span class="ms-faint">—</span>@endif</dd></div>
                    <div><dt>{{ __('Added') }}</dt><dd>{{ $t->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}@if ($t->creator) <span class="ms-faint">· {{ $t->creator->name }}</span>@endif</dd></div>
                </dl>
                @if ($t->notes)
                    <div class="ms-quote" dir="auto"><x-icon name="message" /><p>{{ $t->notes }}</p></div>
                @endif
                <div class="ms-danger-zone @unless ($deletable) ms-danger-zone--calm @endunless">
                    @if ($deletable)
                        <div><strong>{{ __('Delete this trainee') }}</strong><p>{{ __('Only for a record added by mistake. It has no results or papers.') }}</p></div>
                        <button type="button" class="ms-btn ms-btn--danger ms-btn--sm" data-dialog-open="dlg-delete"><x-icon name="trash" />{{ __('Delete') }}</button>
                    @else
                        <div><strong>{{ __('Kept on record') }}</strong><p>{{ __('Trainees with results or papers cannot be deleted, so certificates can always be checked.') }}</p></div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    @if ($deletable)
        <dialog class="ms-dialog" id="dlg-delete" aria-labelledby="dlg-delete-title">
            <form method="POST" action="{{ route('admin.trainees.destroy', $t) }}" class="ms-dialog__body" data-once>
                @csrf
                @method('DELETE')
                <span class="ms-dialog__icon ms-dialog__icon--danger"><x-icon name="trash" /></span>
                <div class="ms-stack ms-stack--sm">
                    <h2 class="ms-dialog__title" id="dlg-delete-title">{{ __('Delete :name?', ['name' => $t->full_name]) }}</h2>
                    <p class="ms-muted ms-small">{{ __('They come off every session list. The audit log keeps a record of it.') }}</p>
                </div>
                <div class="ms-dialog__actions">
                    <button type="button" class="ms-btn ms-btn--outline" data-dialog-close>{{ __('Cancel') }}</button>
                    <button type="submit" class="ms-btn ms-btn--danger-solid">{{ __('Delete trainee') }}</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
