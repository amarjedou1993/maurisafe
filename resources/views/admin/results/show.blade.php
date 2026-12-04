@extends('layouts.app')

{{-- Holds a scan: never kept in the in-memory page cache (Back loads it fresh). --}}
@section('no_page_cache', true)

@php
    $t = $attempt->trainee;
    $session = $exam->courseSession;
    $courseTitle = $session?->course?->title() ?? __('Deleted course');
    $examDate = $exam->exam_date->locale(app()->getLocale())->translatedFormat('j M Y');
    $outcome = old('outcome', $attempt->result === \App\Enums\ExamResult::Absent ? 'absent' : 'score');
    $earlier = $attempt->papers->whereNotNull('replaced_at');
@endphp

@section('title', $t->full_name.' · '.$exam->name())

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.exams.index') }}">{{ __('Exams and results') }}</a></li>
    <li><a href="{{ route('admin.exams.show', $exam) }}">{{ $courseTitle }} · {{ $examDate }}</a></li>
    <li><span aria-current="page" dir="auto">{{ $t->full_name }}</span></li>
@endsection

@section('content')
    <section class="ms-result-head">
        <span class="ms-avatar ms-avatar--lg ms-avatar--trainee" aria-hidden="true">{{ name_initials($t->full_name) }}</span>
        <div class="ms-result-head__main">
            <h1 class="ms-page__title ms-result-head__name"><a href="{{ route('admin.trainees.show', $t) }}" class="ms-link-quiet" dir="auto">{{ $t->full_name }}</a></h1>
            <p class="ms-muted ms-small">
                {{ $courseTitle }} · {{ $exam->name() }}, {{ $examDate }}
                @if ($t->id_number) · <span class="ms-mono" dir="ltr">{{ $t->id_number }}</span>@endif
                @if ($attempt->isResit()) · <span class="ms-badge ms-badge--info">{{ __('Resit, attempt :n', ['n' => $attempt->attempt_number]) }}</span>@endif
            </p>
        </div>
        <div class="ms-result-head__grade">@include('admin.trainees._grade', ['attempt' => $attempt])</div>
        <nav class="ms-stepper" aria-label="{{ __('Other trainees on this sheet') }}">
            @if ($prev)
                <a href="{{ route('admin.results.show', $prev) }}" class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon" rel="prev" aria-label="{{ __('Previous trainee') }}" data-key="k"><x-icon name="chevron-left" class="ms-flip-rtl" /></a>
            @else
                <span class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon is-disabled" aria-hidden="true"><x-icon name="chevron-left" class="ms-flip-rtl" /></span>
            @endif
            <span class="ms-stepper__pos">{{ __(':n of :total', ['n' => $position[0], 'total' => $position[1]]) }}</span>
            @if ($next)
                <a href="{{ route('admin.results.show', $next) }}" class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon" rel="next" aria-label="{{ __('Next trainee') }}" data-key="j"><x-icon name="chevron-right" class="ms-flip-rtl" /></a>
            @else
                <span class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon is-disabled" aria-hidden="true"><x-icon name="chevron-right" class="ms-flip-rtl" /></span>
            @endif
        </nav>
    </section>

    <div class="ms-cols ms-cols--viewer">
        {{-- The paper --}}
        <section class="ms-card ms-card--flush ms-viewer" id="paper" aria-labelledby="paper-title">
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="paper-title"><x-icon name="file" />{{ __('Scanned paper') }}</h2>
                    @if ($paper)
                        <p class="ms-card__sub">
                            <span dir="auto">{{ $paper->original_name }}</span> · {{ $paper->sizeLabel() }}
                            · {{ __('uploaded :time by :name', ['time' => $paper->created_at->locale(app()->getLocale())->diffForHumans(), 'name' => $paper->uploader?->name ?? __('Unknown')]) }}
                        </p>
                    @else
                        <p class="ms-card__sub">{{ __('PDF, JPG or PNG, up to 20 MB. Stored privately: no public link exists.') }}</p>
                    @endif
                </div>
                @if ($paper)
                    <div class="ms-cluster ms-cluster--tight">
                        <a href="{{ route('admin.papers.show', $paper) }}" class="ms-btn ms-btn--ghost ms-btn--sm" target="_blank" rel="noopener"><x-icon name="external" />{{ __('Open') }}</a>
                        <a href="{{ route('admin.papers.show', ['paper' => $paper, 'download' => 1]) }}" data-turbo="false" class="ms-btn ms-btn--ghost ms-btn--sm" title="{{ __('Downloads are written to the audit log.') }}"><x-icon name="download" />{{ __('Download') }}</a>
                    </div>
                @endif
            </div>

            @if ($paper)
                <div class="ms-viewer__stage">
                    @if ($paper->isPdf())
                        <iframe class="ms-viewer__frame" src="{{ route('admin.papers.show', $paper) }}#view=FitH" title="{{ __('Exam paper of :name', ['name' => $t->full_name]) }}" loading="lazy"></iframe>
                    @else
                        <img class="ms-viewer__img" src="{{ route('admin.papers.show', $paper) }}" alt="{{ __('Exam paper of :name', ['name' => $t->full_name]) }}" loading="lazy">
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('admin.results.paper', $attempt) }}" enctype="multipart/form-data" class="ms-upload @if ($paper) ms-upload--replace @endif" data-once>
                @csrf
                <label class="ms-dropzone" data-drop>
                    <span class="ms-dropzone__icon"><x-icon name="upload" /></span>
                    <span class="ms-dropzone__text">
                        <strong>{{ $paper ? __('Replace with a new scan') : __('Upload the scanned paper') }}</strong>
                        <span class="ms-small ms-faint">{{ $paper ? __('The current file is kept in the history.') : __('Drop the file here, or choose it. PDF, JPG or PNG, up to 20 MB.') }}</span>
                    </span>
                    <span class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Choose file') }}</span>
                    <input type="file" name="paper" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required data-upload-auto>
                </label>
                <x-field-error name="paper" />
                <noscript><button type="submit" class="ms-btn ms-btn--primary ms-btn--sm">{{ __('Upload') }}</button></noscript>
            </form>

            @if ($earlier->isNotEmpty())
                <div class="ms-viewer__older">
                    <h3 class="ms-small ms-strong">{{ __('Earlier scans') }}</h3>
                    <ul class="ms-mini-list">
                        @foreach ($earlier as $old)
                            <li>
                                <a href="{{ route('admin.papers.show', $old) }}" class="ms-mini-list__link" target="_blank" rel="noopener">
                                    <span class="ms-mini-list__main">
                                        <strong dir="auto">{{ $old->original_name }}</strong>
                                        <span class="ms-small ms-faint">{{ __('Replaced :time', ['time' => $old->replaced_at->locale(app()->getLocale())->diffForHumans()]) }} · {{ $old->sizeLabel() }}</span>
                                    </span>
                                    <x-icon name="external" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        {{-- The result --}}
        <div class="ms-stack ms-cols__aside">
            <section class="ms-card" aria-labelledby="result-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="result-title">{{ __('Result') }}</h2>
                        <p class="ms-card__sub">{{ $exam->rulesLabel() }}</p>
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.results.update', $attempt) }}" class="ms-stack" data-once novalidate
                      data-sheet data-pass="{{ $exam->passScore() }}" data-distinction="{{ $exam->distinctionScore() ?? '' }}" data-max="{{ $exam->max_score }}"
                      data-label-pass="{{ __('Pass') }}" data-label-fail="{{ __('Fail') }}" data-label-distinction="{{ __('Distinction') }}"
                      data-label-absent="{{ __('Absent') }}" data-label-pending="{{ __('Not marked') }}">
                    @csrf
                    @method('PUT')
                    <fieldset class="ms-fieldset">
                        <legend class="ms-visually-hidden">{{ __('Outcome') }}</legend>
                        <div class="ms-segmented ms-segmented--block">
                            <label class="ms-segmented__item"><input type="radio" name="outcome" value="score" @checked($outcome === 'score') data-outcome><span>{{ __('Sat the exam') }}</span></label>
                            <label class="ms-segmented__item"><input type="radio" name="outcome" value="absent" @checked($outcome === 'absent') data-outcome><span>{{ __('Absent') }}</span></label>
                        </div>
                    </fieldset>

                    <div class="ms-result-score" data-sheet-row>
                        <div class="ms-field @error('score') ms-field--error @enderror ms-result-score__field">
                            <label class="ms-label" for="score">{{ __('Score') }}</label>
                            <div class="ms-score ms-score--lg">
                                <input class="ms-input ms-score__input" type="number" id="score" name="score" value="{{ old('score', $attempt->score !== null ? \App\Models\ExamSession::mark($attempt->score) : '') }}"
                                       min="0" max="{{ $exam->max_score }}" step="0.5" inputmode="decimal" dir="ltr" autocomplete="off" data-sheet-score
                                       @error('score') aria-invalid="true" aria-describedby="score-error" @enderror>
                                <span class="ms-score__max" dir="ltr">/ {{ $exam->max_score }}</span>
                            </div>
                            <x-field-error name="score" />
                        </div>
                        <div class="ms-result-score__grade">
                            <span class="ms-label">{{ __('Gives') }}</span>
                            <span data-sheet-grade aria-live="polite">@include('admin.trainees._grade', ['attempt' => $attempt, 'score' => false])</span>
                        </div>
                        <input type="checkbox" class="ms-visually-hidden" tabindex="-1" aria-hidden="true" data-sheet-absent @checked($outcome === 'absent')>
                    </div>

                    <div class="ms-field @error('certificate_number') ms-field--error @enderror">
                        <label class="ms-label" for="certificate_number">{{ __('Certificate number') }} <span class="ms-optional">{{ __('optional') }}</span></label>
                        <input class="ms-input ms-mono" id="certificate_number" name="certificate_number" value="{{ old('certificate_number', $attempt->certificate_number) }}" maxlength="60" dir="ltr" autocomplete="off"
                               @error('certificate_number') aria-invalid="true" aria-describedby="certificate_number-error" @enderror>
                        <span class="ms-hint">{{ __('As printed on the Highfield certificate, once it arrives.') }}</span>
                        <x-field-error name="certificate_number" />
                    </div>
                    <div class="ms-field">
                        <label class="ms-label" for="notes">{{ __('Notes') }} <span class="ms-optional">{{ __('for staff only') }}</span></label>
                        <textarea class="ms-textarea ms-textarea--short" id="notes" name="notes" rows="2" maxlength="3000" dir="auto">{{ old('notes', $attempt->notes) }}</textarea>
                    </div>
                    <button type="submit" class="ms-btn ms-btn--primary ms-btn--block"><x-icon name="check" />{{ __('Save result') }}</button>
                </form>
                @if ($attempt->recorder && $attempt->result_recorded_at)
                    <p class="ms-card__hint">{{ __('Recorded by :name, :time.', ['name' => $attempt->recorder->name, 'time' => $attempt->result_recorded_at->locale(app()->getLocale())->diffForHumans()]) }}</p>
                @endif
            </section>

            @if ($reviews->isNotEmpty() || $attempt->result === \App\Enums\ExamResult::Pass)
                <section class="ms-card ms-card--flush" id="reviews" aria-labelledby="reviews-title">
                    <div class="ms-card__head">
                        <div class="ms-card__titles">
                            <h2 class="ms-card__title" id="reviews-title"><x-icon name="message" />{{ __('Reviewer feedback') }}
                                @if ($unreadReviewIds)<span class="ms-badge ms-badge--accent">{{ __('New') }}</span>@endif
                            </h2>
                            <p class="ms-card__sub">{{ __('From the reviewer portal. Each change is kept as a version.') }}</p>
                        </div>
                    </div>
                    @if ($reviews->isEmpty())
                        <div class="ms-empty ms-empty--compact">
                            <span class="ms-empty__icon"><x-icon name="clock" /></span>
                            <h3>{{ __('Not reviewed yet') }}</h3>
                            <p>{{ __('Reviewers assigned to this course see this passed paper in their portal.') }}</p>
                        </div>
                    @else
                        @include('review.partials.versions', ['versions' => $reviews, 'showReviewer' => true])
                    @endif
                </section>
            @endif

            <section class="ms-card ms-card--flush" aria-labelledby="hist-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="hist-title">{{ __('History') }}</h2></div>
                @include('admin.partials.history', ['history' => $history])
            </section>
        </div>
    </div>
@endsection
