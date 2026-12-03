{{-- Shared by "Set up the exam" and "Edit exam". Needs $exam. --}}
@php
    $hasDistinction = (bool) old('has_distinction', $exam->exists || $exam->distinction_percent ? ($exam->distinction_percent ? '1' : '0') : '1');
    $field = fn (string $name) => $errors->has($name) ? 'aria-invalid=true aria-describedby='.$name.'-error' : '';
@endphp

@if ($errors->any())
    <div class="ms-form-section ms-form-section--alert">
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" />
            <div>{{ trans_choice('{1} One field needs attention.|[2,*] :count fields need attention.', count($errors->all())) }}</div>
        </div>
    </div>
@endif

<section class="ms-form-section" aria-labelledby="s-when">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-when"><span class="ms-form-section__n">1</span>{{ __('When and who') }}</h2>
    </div>
    <div class="ms-grid-fields">
        <div class="ms-field @error('exam_date') ms-field--error @enderror">
            <label class="ms-label" for="exam_date">{{ __('Exam date') }}</label>
            <input class="ms-input" type="date" id="exam_date" name="exam_date" value="{{ old('exam_date', $exam->exam_date?->toDateString()) }}" required dir="ltr" {!! $field('exam_date') !!}>
            <x-field-error name="exam_date" />
        </div>
        <div class="ms-field @error('title') ms-field--error @enderror">
            <label class="ms-label" for="title">{{ __('Name') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="title" name="title" value="{{ old('title', $exam->title) }}" maxlength="120" dir="auto" placeholder="{{ __('Final exam') }}">
            <x-field-error name="title" />
        </div>
        <div class="ms-field @error('examiner_name') ms-field--error @enderror">
            <label class="ms-label" for="examiner_name">{{ __('Invigilator') }} <span class="ms-optional">{{ __('optional') }}</span></label>
            <input class="ms-input" id="examiner_name" name="examiner_name" value="{{ old('examiner_name', $exam->examiner_name) }}" maxlength="255" dir="auto">
            <x-field-error name="examiner_name" />
        </div>
    </div>
</section>

<section class="ms-form-section" aria-labelledby="s-marks" data-marking
         data-hint-pass="{{ __('Pass from :score out of :max.') }}" data-hint-distinction="{{ __('Distinction from :score out of :max.') }}" data-hint-none="{{ __('Results are only Pass or Fail.') }}">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-marks"><span class="ms-form-section__n">2</span>{{ __('How it is marked') }}</h2>
        <p class="ms-small ms-muted">{{ __('Highfield level 2 papers are usually 15 multiple-choice questions: 60% to pass, 80% for a distinction. Check the paper’s own cover sheet.') }}</p>
    </div>
    <div class="ms-grid-fields ms-grid-fields--marks">
        <div class="ms-field @error('max_score') ms-field--error @enderror">
            <label class="ms-label" for="max_score">{{ __('Marked out of') }}</label>
            <div class="ms-affix">
                <input class="ms-input" type="number" id="max_score" name="max_score" value="{{ old('max_score', $exam->max_score) }}" min="1" max="500" step="1" required inputmode="numeric" dir="ltr" data-marking-max {!! $field('max_score') !!}>
                <span class="ms-affix__text">{{ __('marks') }}</span>
            </div>
            <span class="ms-hint">{{ __('One mark per question on a multiple-choice paper.') }}</span>
            <x-field-error name="max_score" />
        </div>
        <div class="ms-field @error('pass_percent') ms-field--error @enderror">
            <label class="ms-label" for="pass_percent">{{ __('Pass mark') }}</label>
            <div class="ms-affix">
                <input class="ms-input" type="number" id="pass_percent" name="pass_percent" value="{{ old('pass_percent', $exam->pass_percent) }}" min="1" max="100" step="1" required inputmode="numeric" dir="ltr" data-marking-pass {!! $field('pass_percent') !!}>
                <span class="ms-affix__text">%</span>
            </div>
            <span class="ms-hint" data-marking-pass-hint></span>
            <x-field-error name="pass_percent" />
        </div>
        <div class="ms-field @error('distinction_percent') ms-field--error @enderror">
            <label class="ms-check ms-label">
                <input type="hidden" name="has_distinction" value="0">
                <input type="checkbox" name="has_distinction" value="1" @checked($hasDistinction) data-marking-has-distinction>
                <span>{{ __('Has a distinction grade') }}</span>
            </label>
            <div class="ms-affix">
                <input class="ms-input" type="number" id="distinction_percent" name="distinction_percent" value="{{ old('distinction_percent', $exam->distinction_percent ?? \App\Models\ExamSession::DEFAULT_DISTINCTION_PERCENT) }}" min="1" max="100" step="1" inputmode="numeric" dir="ltr" aria-label="{{ __('Distinction mark') }}" data-marking-distinction {!! $field('distinction_percent') !!}>
                <span class="ms-affix__text">%</span>
            </div>
            <span class="ms-hint" data-marking-distinction-hint></span>
            <x-field-error name="distinction_percent" />
        </div>
    </div>
    <div class="ms-scale" data-marking-scale aria-hidden="true">
        <svg class="ms-rules__scale" viewBox="0 0 100 6" preserveAspectRatio="none" focusable="false">
            <rect class="ms-rules__band ms-rules__band--fail" x="0" y="0" width="60" height="6" data-scale-fail/>
            <rect class="ms-rules__band ms-rules__band--pass" x="60" y="0" width="20" height="6" data-scale-pass/>
            <rect class="ms-rules__band ms-rules__band--distinction" x="80" y="0" width="20" height="6" data-scale-distinction/>
        </svg>
        <span class="ms-scale__legend"><span class="ms-scale__key ms-scale__key--fail">{{ __('Fail') }}</span><span class="ms-scale__key ms-scale__key--pass">{{ __('Pass') }}</span><span class="ms-scale__key ms-scale__key--distinction" data-scale-distinction-key>{{ __('Distinction') }}</span></span>
    </div>
    @if (! empty($marked))
        <div class="ms-alert ms-alert--info"><x-icon name="info" /><div>{{ trans_choice('{1} 1 score is already entered. If you change the marks, it is graded again under the new rules, and the change is logged.|[2,*] :count scores are already entered. If you change the marks, they are graded again under the new rules, and each change is logged.', $marked) }}</div></div>
    @endif
</section>

<section class="ms-form-section" aria-labelledby="s-notes">
    <div class="ms-form-section__intro">
        <h2 class="ms-card__title" id="s-notes"><span class="ms-form-section__n">3</span>{{ __('Notes') }} <span class="ms-optional">{{ __('for staff only') }}</span></h2>
    </div>
    <div class="ms-field">
        <label class="ms-visually-hidden" for="notes">{{ __('Notes') }}</label>
        <textarea class="ms-textarea ms-textarea--short" id="notes" name="notes" rows="2" maxlength="3000" dir="auto" placeholder="{{ __('For example: paper version 3, sent to Highfield on 20 December.') }}">{{ old('notes', $exam->notes) }}</textarea>
        <x-field-error name="notes" />
    </div>
</section>
