@extends('layouts.app')

{{-- Holds a scan: never kept in the in-memory page cache (Back loads it fresh). --}}
@section('no_page_cache', true)

@php
    $t = $attempt->trainee;
    $session = $exam->courseSession;
    $courseTitle = $session?->course?->title() ?? __('Deleted course');
    $examDate = $exam->exam_date->locale(app()->getLocale())->translatedFormat('j M Y');
    $verdictNow = old('verdict', $mine?->verdict?->value);
    $idTail = $t->id_number ? mb_substr(preg_replace('/\s+/', '', $t->id_number), -4) : null;
    $earlier = $versions->reject(fn ($v) => $v->is_current);
@endphp

@section('title', $t->full_name.' · '.__('Review'))

@section('crumbs')
    <li><a href="{{ route('review.papers.index') }}">{{ __('Papers to review') }}</a></li>
    <li><span>{{ $courseTitle }} · {{ $examDate }}</span></li>
    <li><span aria-current="page" dir="auto">{{ $t->full_name }}</span></li>
@endsection

@section('content')
    <section class="ms-result-head">
        <span class="ms-avatar ms-avatar--lg ms-avatar--trainee" aria-hidden="true">{{ name_initials($t->full_name) }}</span>
        <div class="ms-result-head__main">
            <h1 class="ms-page__title ms-result-head__name" dir="auto">{{ $t->full_name }}</h1>
            <p class="ms-muted ms-small">
                {{ $courseTitle }} · {{ $exam->name() }}, {{ $examDate }}
                @if ($session?->reference) · <span class="ms-mono" dir="ltr">{{ $session->reference }}</span>@endif
                @if ($attempt->isResit()) · <span class="ms-badge ms-badge--info">{{ __('Resit, attempt :n', ['n' => $attempt->attempt_number]) }}</span>@endif
            </p>
        </div>
        <div class="ms-result-head__grade ms-cluster ms-cluster--tight">
            @include('admin.trainees._grade', ['attempt' => $attempt])
            @if ($mine)@include('review.partials.verdict', ['verdict' => $mine->verdict])@endif
        </div>
        @if ($position[1] > 1)
            <nav class="ms-stepper" aria-label="{{ __('Other passed trainees in this exam') }}">
                @if ($prev)
                    <a href="{{ route('review.papers.show', $prev) }}" class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon" rel="prev" aria-label="{{ __('Previous trainee') }}" title="{{ __('Previous trainee') }} (K)" data-key="k"><x-icon name="chevron-left" class="ms-flip-rtl" /></a>
                @else
                    <span class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon is-disabled" aria-hidden="true"><x-icon name="chevron-left" class="ms-flip-rtl" /></span>
                @endif
                <span class="ms-stepper__pos">{{ __(':n of :total', ['n' => $position[0], 'total' => $position[1]]) }}</span>
                @if ($next)
                    <a href="{{ route('review.papers.show', $next) }}" class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon" rel="next" aria-label="{{ __('Next trainee') }}" title="{{ __('Next trainee') }} (J)" data-key="j"><x-icon name="chevron-right" class="ms-flip-rtl" /></a>
                @else
                    <span class="ms-btn ms-btn--outline ms-btn--sm ms-btn--icon is-disabled" aria-hidden="true"><x-icon name="chevron-right" class="ms-flip-rtl" /></span>
                @endif
            </nav>
        @endif
    </section>

    <div class="ms-cols ms-cols--viewer">
        {{-- The paper: view only, watermarked --}}
        <section class="ms-card ms-card--flush ms-viewer ms-rv-viewer" id="paper" aria-labelledby="paper-title" data-viewer>
            <div class="ms-card__head">
                <div class="ms-card__titles">
                    <h2 class="ms-card__title" id="paper-title"><x-icon name="file" />{{ __('Scanned paper') }}</h2>
                    <p class="ms-card__sub">
                        @if ($paper)
                            {{ trans_choice('{1} 1 page|[2,*] :count pages', $paper->page_count ?: 1) }} · {{ __('scanned :date', ['date' => $paper->created_at->locale(app()->getLocale())->translatedFormat('j M Y')]) }}
                        @else
                            {{ __('Maurisafe has not uploaded the scan yet.') }}
                        @endif
                    </p>
                </div>
                @if ($paper && ! $paper->isPdf())
                    <div class="ms-rv-tools" role="toolbar" aria-label="{{ __('Paper view') }}">
                        <button type="button" class="ms-rv-tools__btn" data-viewer-zoom="-1" aria-label="{{ __('Zoom out') }}" title="{{ __('Zoom out') }} (−)"><x-icon name="zoom-out" /></button>
                        <output class="ms-rv-tools__level" data-viewer-level aria-live="polite">100%</output>
                        <button type="button" class="ms-rv-tools__btn" data-viewer-zoom="1" aria-label="{{ __('Zoom in') }}" title="{{ __('Zoom in') }} (+)"><x-icon name="zoom-in" /></button>
                        <span class="ms-rv-tools__sep" aria-hidden="true"></span>
                        <button type="button" class="ms-rv-tools__btn" data-viewer-rotate aria-label="{{ __('Rotate') }}" title="{{ __('Rotate') }} (R)"><x-icon name="rotate" /></button>
                        <button type="button" class="ms-rv-tools__btn" data-viewer-fit aria-label="{{ __('Fit to width') }}" title="{{ __('Fit to width') }} (0)"><x-icon name="maximize" /></button>
                    </div>
                @endif
            </div>

            @if ($paper)
                <div class="ms-viewer__stage ms-rv-stage" data-viewer-stage>
                    <div class="ms-rv-sheet" data-viewer-sheet>
                        @if ($paper->isPdf())
                            <iframe class="ms-viewer__frame" src="{{ $scanUrl }}#toolbar=0&amp;navpanes=0&amp;view=FitH" title="{{ __('Exam paper of :name', ['name' => $t->full_name]) }}"></iframe>
                        @else
                            <img class="ms-viewer__img ms-rv-img" src="{{ $scanUrl }}" alt="{{ __('Exam paper of :name', ['name' => $t->full_name]) }}" draggable="false" data-viewer-img>
                        @endif
                        {{-- Images get the mark drawn into their pixels on the server; PDFs get it on top. --}}
                        @if ($paper->isPdf() || ! function_exists('imagerotate'))
                            <div class="ms-rv-mark" aria-hidden="true">
                                @for ($i = 0; $i < 18; $i++)<span>{{ $watermark }}</span>@endfor
                            </div>
                        @endif
                    </div>
                </div>
                <p class="ms-rv-foot">
                    <x-icon name="lock" />
                    <span>{{ __('View only. Marked with your name, and this opening is in the audit log.') }}</span>
                </p>
            @else
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="file" /></span>
                    <h3>{{ __('The scan is not in yet') }}</h3>
                    <p>{{ __('Maurisafe records the result first and uploads the scanned paper after. Come back to it later.') }}</p>
                </div>
            @endif
        </section>

        <div class="ms-stack ms-cols__aside">
            {{-- The review --}}
            @if ($canWrite)
                <section class="ms-card ms-rv-form" id="review" aria-labelledby="review-title">
                    <div class="ms-card__head">
                        <div class="ms-card__titles">
                            <h2 class="ms-card__title" id="review-title">{{ $mine ? __('Your review') : __('Review this paper') }}</h2>
                            <p class="ms-card__sub">
                                @if ($mine)
                                    {{ __('Version :n, saved :time.', ['n' => $mine->version, 'time' => $mine->created_at->locale(app()->getLocale())->diffForHumans()]) }}
                                    @if ($mine->read_by_admin_at)<span class="ms-yes"><x-icon name="check" />{{ __('Seen by Maurisafe') }}</span>@endif
                                @else
                                    {{ __('Does the paper support the pass of :score?', ['score' => $attempt->scoreLabel() ?? '']) }}
                                @endif
                            </p>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('review.papers.review', $attempt) }}" class="ms-stack" data-once novalidate>
                        @csrf
                        <fieldset class="ms-fieldset" @disabled(! $paper)>
                            <legend class="ms-visually-hidden">{{ __('Verdict') }}</legend>
                            <div class="ms-status-picker">
                                @foreach (\App\Enums\ReviewVerdict::cases() as $v)
                                    <label class="ms-status-picker__item ms-tone--{{ $v->tone() }}">
                                        <input type="radio" name="verdict" value="{{ $v->value }}" @checked($verdictNow === $v->value) required data-verdict>
                                        <span class="ms-status-picker__icon"><x-icon :name="$v->icon()" /></span>
                                        <span class="ms-status-picker__text">
                                            <strong>{{ $v === \App\Enums\ReviewVerdict::Approved ? __('Approve') : __('Raise a query') }}</strong>
                                            <span>{{ $v->help() }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                            <x-field-error name="verdict" />
                        </fieldset>
                        <div class="ms-field @error('body') ms-field--error @enderror">
                            <label class="ms-label" for="body">{{ __('Comment') }} <span class="ms-optional" data-comment-hint data-required="{{ __('required for a query') }}" data-optional="{{ __('optional') }}">{{ $verdictNow === 'query' ? __('required for a query') : __('optional') }}</span></label>
                            <textarea class="ms-textarea" id="body" name="body" rows="5" maxlength="3000" dir="auto" data-char-count
                                      placeholder="{{ __('For example: answer 7 looks changed after marking.') }}"
                                      @disabled(! $paper) @error('body') aria-invalid="true" aria-describedby="body-error" @enderror>{{ old('body', $mine?->body) }}</textarea>
                            <x-field-error name="body" />
                        </div>
                        @if ($mine)
                            <p class="ms-hint ms-rv-version"><x-icon name="history" />{{ __('Saving keeps version :n in the history and adds version :next.', ['n' => $mine->version, 'next' => $mine->version + 1]) }}</p>
                        @endif
                        <div class="ms-rv-form__actions">
                            <button type="submit" class="ms-btn ms-btn--outline" @disabled(! $paper)>{{ $mine ? __('Save change') : __('Save') }}</button>
                            <button type="submit" name="next" value="1" class="ms-btn ms-btn--primary" @disabled(! $paper)>
                                {{ $remaining ? __('Save and next') : __('Save and finish') }}<x-icon name="arrow-right" class="ms-flip-rtl" />
                            </button>
                        </div>
                        @if ($remaining)
                            <p class="ms-card__hint">{{ trans_choice('{1} 1 more paper is waiting after this one.|[2,*] :count more papers are waiting after this one.', $remaining) }}</p>
                        @endif
                    </form>
                </section>
            @else
                <section class="ms-card ms-card--flush" id="review" aria-labelledby="review-title">
                    <div class="ms-card__head">
                        <div class="ms-card__titles">
                            <h2 class="ms-card__title" id="review-title">{{ __('Reviews') }}</h2>
                            <p class="ms-card__sub">{{ __('Read-only: reviews are written by reviewers.') }}</p>
                        </div>
                    </div>
                    @include('review.partials.versions', ['versions' => $versions, 'showReviewer' => true])
                </section>
            @endif

            {{-- Facts --}}
            <section class="ms-card ms-card--flush" aria-labelledby="facts-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="facts-title">{{ __('About this exam') }}</h2></div>
                <dl class="ms-dl ms-card__body">
                    <div><dt>{{ __('Score') }}</dt><dd><span dir="ltr">{{ $attempt->scoreLabel() }}</span> <span class="ms-faint ms-small">({{ $attempt->percent() }}%)</span></dd></div>
                    <div><dt>{{ __('Marking') }}</dt><dd class="ms-rv-dd-soft">{{ $exam->rulesLabel() }}</dd></div>
                    @if ($attempt->certificate_number)
                        <div><dt>{{ __('Certificate') }}</dt><dd class="ms-mono" dir="ltr">{{ $attempt->certificate_number }}</dd></div>
                    @endif
                    <div><dt>{{ __('Session') }}</dt><dd>{{ $session?->dateLabel() }}@if ($session?->city) <span class="ms-faint ms-small">· {{ $session->city }}</span>@endif</dd></div>
                    @if ($exam->examiner_name)
                        <div><dt>{{ __('Examiner') }}</dt><dd dir="auto">{{ $exam->examiner_name }}</dd></div>
                    @endif
                    @if ($t->company)
                        <div><dt>{{ __('Company') }}</dt><dd dir="auto">{{ $t->company }}</dd></div>
                    @endif
                    @if ($idTail)
                        <div><dt>{{ __('ID number') }}</dt><dd><span class="ms-mono" dir="ltr">•••• {{ $idTail }}</span> <span class="ms-faint ms-small">{{ __('last 4 only') }}</span></dd></div>
                    @endif
                </dl>
            </section>

            @if ($canWrite && $earlier->isNotEmpty())
                <section class="ms-card ms-card--flush" aria-labelledby="versions-title">
                    <div class="ms-card__head"><h2 class="ms-card__title" id="versions-title"><x-icon name="history" />{{ __('Earlier versions') }}</h2></div>
                    @include('review.partials.versions', ['versions' => $earlier, 'showReviewer' => false])
                </section>
            @endif
        </div>
    </div>
@endsection
