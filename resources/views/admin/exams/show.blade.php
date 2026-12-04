@extends('layouts.app')

@php
    $session = $exam->courseSession;
    $course = $session?->course;
    $courseTitle = $course?->title() ?? __('Deleted course');
    $date = $exam->exam_date->locale(app()->getLocale());
    $toMark = $stats['total'] - $stats['marked'];
    $sat = $stats['passed'] + $stats['failed'];
    $passScore = \App\Models\ExamSession::mark($exam->passScore());
    $distScore = $exam->distinctionScore() !== null ? \App\Models\ExamSession::mark($exam->distinctionScore()) : null;
@endphp

@section('title', $courseTitle.' · '.$exam->name())

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.exams.index') }}">{{ __('Exams and results') }}</a></li>
    <li><span aria-current="page">{{ $courseTitle }} · {{ $date->translatedFormat('j M Y') }}</span></li>
@endsection

@section('content')
    @error('action')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    <section class="ms-course-head">
        <span class="ms-datechip ms-datechip--lg" aria-hidden="true">
            <span class="ms-datechip__month">{{ $date->translatedFormat('M') }}</span>
            <span class="ms-datechip__day">{{ $date->format('j') }}</span>
        </span>
        <div class="ms-course-head__main">
            <div class="ms-cluster">
                @if ($stats['total'] === 0)
                    <span class="ms-status ms-status--neutral">{{ __('No trainees yet') }}</span>
                @elseif ($toMark > 0)
                    <span class="ms-status ms-status--warning">{{ trans_choice('{1} 1 to mark|[2,*] :count to mark', $toMark) }}</span>
                @else
                    <span class="ms-status ms-status--success">{{ __('All marked') }}</span>
                @endif
                <span class="ms-badge">{{ $exam->name() }}</span>
            </div>
            <h1 class="ms-page__title">{{ $courseTitle }}</h1>
            <p class="ms-muted">
                {{ __('Session :date', ['date' => $session?->dateLabel()]) }}
                @if ($exam->examiner_name) · {{ __('Invigilator: :name', ['name' => $exam->examiner_name]) }}@endif
            </p>
        </div>
        <div class="ms-course-head__actions">
            @if ($session)
                <a href="{{ route('admin.sessions.trainees', $session) }}" class="ms-btn ms-btn--outline"><x-icon name="users" />{{ __('Trainee list') }}</a>
            @endif
            <a href="{{ route('admin.exams.edit', $exam) }}" class="ms-btn ms-btn--outline"><x-icon name="pencil" />{{ __('Edit exam') }}</a>
        </div>
    </section>

    {{-- Marking rules --}}
    <section class="ms-rules" aria-label="{{ __('How it is marked') }}">
        <div class="ms-rules__item">
            <span class="ms-rules__label">{{ __('Marked out of') }}</span>
            <span class="ms-rules__value" dir="ltr">{{ $exam->max_score }}</span>
        </div>
        <div class="ms-rules__item ms-rules__item--pass">
            <span class="ms-rules__label">{{ __('Pass from') }}</span>
            <span class="ms-rules__value"><span dir="ltr">{{ $passScore }}</span> <small>{{ $exam->pass_percent }}%</small></span>
        </div>
        <div class="ms-rules__item ms-rules__item--distinction">
            <span class="ms-rules__label">{{ __('Distinction from') }}</span>
            @if ($distScore !== null)
                <span class="ms-rules__value"><span dir="ltr">{{ $distScore }}</span> <small>{{ $exam->distinction_percent }}%</small></span>
            @else
                <span class="ms-rules__value ms-rules__value--none">{{ __('No distinction') }}</span>
            @endif
        </div>
        @php $d = $exam->distinction_percent ?? 100; @endphp
        <svg class="ms-rules__scale" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <rect class="ms-rules__band ms-rules__band--fail" x="0" y="0" width="{{ $exam->pass_percent }}" height="6"/>
            <rect class="ms-rules__band ms-rules__band--pass" x="{{ $exam->pass_percent }}" y="0" width="{{ $d - $exam->pass_percent }}" height="6"/>
            @if ($exam->distinction_percent)<rect class="ms-rules__band ms-rules__band--distinction" x="{{ $d }}" y="0" width="{{ 100 - $d }}" height="6"/>@endif
        </svg>
    </section>

    {{-- Key numbers --}}
    <section class="ms-kpis ms-kpis--sheet" aria-label="{{ __('Key numbers') }}">
        <article class="ms-kpi ms-kpi--{{ $toMark ? 'warning' : 'success' }}">
            <div class="ms-kpi__top"><span class="ms-kpi__icon"><x-icon name="clipboard" /></span><h2 class="ms-kpi__label">{{ __('Marked') }}</h2></div>
            <div class="ms-kpi__body"><span class="ms-kpi__value">{{ $stats['marked'] }}<small>/{{ $stats['total'] }}</small></span></div>
            <p class="ms-kpi__foot">{{ $toMark ? trans_choice('{1} 1 still to mark|[2,*] :count still to mark', $toMark) : __('Every trainee has a result') }}</p>
        </article>
        <article class="ms-kpi ms-kpi--success">
            <div class="ms-kpi__top"><span class="ms-kpi__icon"><x-icon name="check-circle" /></span><h2 class="ms-kpi__label">{{ __('Passed') }}</h2></div>
            <div class="ms-kpi__body"><span class="ms-kpi__value">{{ $stats['passed'] }}</span></div>
            <p class="ms-kpi__foot">{{ $sat ? __(':rate% of those who sat it', ['rate' => (int) round($stats['passed'] / $sat * 100)]) : __('No scores yet') }}@if ($stats['failed']) · {{ trans_choice('{1} 1 fail|[2,*] :count fails', $stats['failed']) }}@endif</p>
        </article>
        <article class="ms-kpi ms-kpi--accent">
            <div class="ms-kpi__top"><span class="ms-kpi__icon"><x-icon name="award" /></span><h2 class="ms-kpi__label">{{ __('Distinctions') }}</h2></div>
            <div class="ms-kpi__body"><span class="ms-kpi__value">{{ $stats['distinction'] }}</span></div>
            <p class="ms-kpi__foot">{{ $stats['average'] !== null ? __('Average score :avg%', ['avg' => $stats['average']]) : __('No scores yet') }}</p>
        </article>
        <article class="ms-kpi ms-kpi--ink">
            <div class="ms-kpi__top"><span class="ms-kpi__icon"><x-icon name="file" /></span><h2 class="ms-kpi__label">{{ __('Papers uploaded') }}</h2></div>
            <div class="ms-kpi__body"><span class="ms-kpi__value">{{ $stats['papers'] }}<small>/{{ $stats['total'] - $stats['absent'] }}</small></span></div>
            <p class="ms-kpi__foot">{{ $stats['absent'] ? trans_choice('{1} 1 absent, no paper needed|[2,*] :count absent, no paper needed', $stats['absent']) : __('Stored privately, every view logged') }}</p>
        </article>
    </section>

    @if ($missing > 0)
        <div class="ms-hintbar">
            <x-icon name="user-plus" />
            <p>{{ trans_choice('{1} 1 trainee on the session’s list is not on this sheet yet.|[2,*] :count trainees on the session’s list are not on this sheet yet.', $missing) }}</p>
            <form method="POST" action="{{ route('admin.exams.sync', $exam) }}" data-once>
                @csrf
                <button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="plus" />{{ __('Add them') }}</button>
            </form>
        </div>
    @endif

    {{-- The results sheet --}}
    <section class="ms-card ms-card--flush ms-sheet" aria-labelledby="sheet-title">
        <div class="ms-card__head">
            <div class="ms-card__titles">
                <h2 class="ms-card__title" id="sheet-title">{{ __('Results sheet') }}</h2>
                <p class="ms-card__sub">{{ __('Type each score out of :max. The result updates as you type; nothing is saved until you press Save.', ['max' => $exam->max_score]) }}</p>
            </div>
        </div>

        @if ($attempts->isEmpty())
            <div class="ms-empty ms-empty--compact">
                <span class="ms-empty__icon"><x-icon name="users" /></span>
                <h3>{{ __('No trainees on this sheet') }}</h3>
                <p>{{ __('Add trainees to the session’s list. They appear here to be marked.') }}</p>
                @if ($session)<a href="{{ route('admin.sessions.trainees', $session) }}" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="user-plus" />{{ __('Add trainees') }}</a>@endif
            </div>
        @else
            <form method="POST" action="{{ route('admin.exams.results', $exam) }}" id="sheet-form" data-once data-dirty-guard novalidate
                  data-sheet data-pass="{{ $exam->passScore() }}" data-distinction="{{ $exam->distinctionScore() ?? '' }}" data-max="{{ $exam->max_score }}"
                  data-label-pass="{{ __('Pass') }}" data-label-fail="{{ __('Fail') }}" data-label-distinction="{{ __('Distinction') }}"
                  data-label-absent="{{ __('Absent') }}" data-label-pending="{{ __('Not marked') }}">
                @csrf
                @method('PUT')
                @if ($errors->has('results.*'))
                    <div class="ms-alert ms-alert--danger ms-sheet__alert" role="alert"><x-icon name="alert" /><div>{{ __('Some scores need fixing. They are marked in red below.') }}</div></div>
                @endif
                <table class="ms-table ms-table--people ms-dt ms-dt--sheet">
                    <thead>
                        <tr>
                            <th scope="col" class="ms-dt__w-person">{{ __('Trainee') }}</th>
                            <th scope="col" class="ms-dt__w-score">{{ __('Score') }}</th>
                            <th scope="col" class="ms-dt__w-grade">{{ __('Result') }}</th>
                            <th scope="col" class="ms-dt__w-absent">{{ __('Absent') }}</th>
                            <th scope="col">{{ __('Scanned paper') }}</th>
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($attempts as $a)
                            @php
                                $t = $a->trainee;
                                $key = "results.{$a->ulid}";
                                $score = old("$key.score", $a->score !== null ? \App\Models\ExamSession::mark($a->score) : '');
                                $absent = (bool) old("$key.absent", $a->result === \App\Enums\ExamResult::Absent);
                                $paper = $a->currentPaper;
                                $bad = $errors->has("$key.score");
                            @endphp
                            <tr id="r-{{ $a->ulid }}" class="ms-sheet__row @if ($absent) is-absent @endif" data-sheet-row>
                                <td>
                                    <a href="{{ route('admin.results.show', $a) }}" class="ms-person">
                                        <span class="ms-avatar ms-avatar--trainee" aria-hidden="true">{{ name_initials($t->full_name) }}</span>
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" dir="auto">{{ $t->full_name }}</span>
                                            <span class="ms-person__email" dir="auto">
                                                {{ $t->id_number ?: ($t->company ?: '—') }}
                                                @if ($a->isResit())<span class="ms-badge ms-badge--info">{{ __('Resit') }}</span>@endif
                                            </span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Score') }}">
                                    <div class="ms-score @if ($bad) ms-score--error @endif">
                                        <label class="ms-visually-hidden" for="score-{{ $a->ulid }}">{{ __('Score of :name', ['name' => $t->full_name]) }}</label>
                                        <input class="ms-input ms-score__input" type="number" id="score-{{ $a->ulid }}" name="{{ "results[{$a->ulid}][score]" }}" value="{{ $score }}"
                                               min="0" max="{{ $exam->max_score }}" step="0.5" inputmode="decimal" dir="ltr" autocomplete="off" data-sheet-score
                                               @if ($absent) disabled @endif
                                               @if ($bad) aria-invalid="true" aria-describedby="score-{{ $a->ulid }}-error" @endif>
                                        <span class="ms-score__max" dir="ltr">/ {{ $exam->max_score }}</span>
                                    </div>
                                    @if ($bad)<p class="ms-error" id="score-{{ $a->ulid }}-error">{{ $errors->first("$key.score") }}</p>@endif
                                </td>
                                <td data-label="{{ __('Result') }}">
                                    <span data-sheet-grade aria-live="polite">@include('admin.trainees._grade', ['attempt' => $a, 'score' => false])</span>
                                </td>
                                <td data-label="{{ __('Absent') }}">
                                    <label class="ms-switch" title="{{ __('Absent') }}">
                                        <input type="hidden" name="{{ "results[{$a->ulid}][absent]" }}" value="0">
                                        <input type="checkbox" name="{{ "results[{$a->ulid}][absent]" }}" value="1" @checked($absent) data-sheet-absent>
                                        <span class="ms-switch__track" aria-hidden="true"></span>
                                        <span class="ms-visually-hidden">{{ __(':name was absent', ['name' => $t->full_name]) }}</span>
                                    </label>
                                </td>
                                <td data-label="{{ __('Scanned paper') }}" class="ms-sheet__paper">
                                    @if ($paper)
                                        <span class="ms-paper-chip">
                                            <a href="{{ route('admin.results.show', $a) }}#paper" class="ms-paper-chip__link" title="{{ $paper->original_name }}">
                                                <span class="ms-paper-chip__icon ms-paper-chip__icon--{{ $paper->isPdf() ? 'pdf' : 'img' }}">{{ $paper->isPdf() ? 'PDF' : strtoupper(pathinfo($paper->path, PATHINFO_EXTENSION)) }}</span>
                                                <span class="ms-paper-chip__meta">
                                                    <span class="ms-paper-chip__name">{{ __('View paper') }}</span>
                                                    <span class="ms-small ms-faint">{{ $paper->sizeLabel() }}@if ($paper->page_count && $paper->isPdf()) · {{ trans_choice('{1} 1 page|[2,*] :count pages', $paper->page_count) }}@endif</span>
                                                </span>
                                            </a>
                                            <label class="ms-btn ms-btn--ghost ms-btn--sm ms-upload-btn" title="{{ __('Replace with a new scan') }}">
                                                <x-icon name="refresh" /><span class="ms-visually-hidden">{{ __('Replace the paper of :name', ['name' => $t->full_name]) }}</span>
                                                <input type="file" name="paper" form="up-{{ $a->ulid }}" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-upload-auto>
                                            </label>
                                        </span>
                                    @elseif ($absent)
                                        <span class="ms-faint ms-small">{{ __('Not needed') }}</span>
                                    @else
                                        <label class="ms-dropzone-mini" data-drop>
                                            <x-icon name="upload" />
                                            <span><strong>{{ __('Upload') }}</strong> <span class="ms-dropzone-mini__hint">{{ __('PDF or photo') }}</span></span>
                                            <input type="file" name="paper" form="up-{{ $a->ulid }}" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" data-upload-auto aria-label="{{ __('Upload the paper of :name', ['name' => $t->full_name]) }}">
                                        </label>
                                    @endif
                                    <noscript><button type="submit" form="up-{{ $a->ulid }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Send file') }}</button></noscript>
                                </td>
                                <td class="ms-row-link__arrow"><a href="{{ route('admin.results.show', $a) }}" class="ms-icon-link" aria-label="{{ __('Open the result of :name', ['name' => $t->full_name]) }}"><x-icon name="chevron-right" class="ms-flip-rtl" /></a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="ms-form-actions ms-form-actions--sticky">
                    <p class="ms-form-actions__note ms-small ms-faint" data-sheet-summary data-unsaved="{{ __(':count changes not saved yet.') }}">{{ __('Scores are saved for everyone at once.') }}</p>
                    <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Save results') }}</button>
                </div>
            </form>

            {{-- One small upload form per trainee: the file inputs in the sheet point here with form="…". --}}
            @foreach ($attempts as $a)
                <form method="POST" action="{{ route('admin.results.paper', $a) }}" enctype="multipart/form-data" id="up-{{ $a->ulid }}" class="ms-visually-hidden" data-upload-form
                      data-failed="{{ __('The paper of :name could not be sent. Try again, or try a smaller scan.', ['name' => $a->trainee->full_name]) }}">
                    @csrf
                    <input type="hidden" name="back" value="sheet">
                </form>
            @endforeach
        @endif
    </section>

    <div class="ms-cols ms-cols--even">
        <section class="ms-card ms-card--flush" aria-labelledby="about-title">
            <div class="ms-card__head"><h2 class="ms-card__title" id="about-title">{{ __('About this exam') }}</h2></div>
            <dl class="ms-dl ms-card__body">
                <div><dt>{{ __('Exam date') }}</dt><dd>{{ $date->translatedFormat('l j F Y') }}</dd></div>
                <div><dt>{{ __('Invigilator') }}</dt><dd>{{ $exam->examiner_name ?: '—' }}</dd></div>
                <div><dt>{{ __('Course session') }}</dt><dd>@if ($session)<a href="{{ route('admin.sessions.edit', $session) }}">{{ $session->dateLabel() }}</a> <span class="ms-faint">· {{ $session->language->label() }} · {{ $session->placeLabel() }}</span>@else — @endif</dd></div>
                <div><dt>{{ __('Marking') }}</dt><dd>{{ $exam->rulesLabel() }}</dd></div>
            </dl>
            @if ($exam->notes)<div class="ms-quote" dir="auto"><x-icon name="message" /><p>{{ $exam->notes }}</p></div>@endif
        </section>
        <section class="ms-card ms-card--flush" aria-labelledby="hist-title">
            <div class="ms-card__head"><h2 class="ms-card__title" id="hist-title">{{ __('History') }}</h2></div>
            @include('admin.partials.history', ['history' => $history])
        </section>
    </div>
@endsection
