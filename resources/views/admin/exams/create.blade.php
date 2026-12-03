@extends('layouts.app')

@section('title', __('Set up the exam'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.sessions.trainees', $session) }}">{{ $session->course?->title() }} · {{ $session->dateLabel() }}</a></li>
    <li><span aria-current="page">{{ __('Set up the exam') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Set up the exam') }}</h1>
            <p class="ms-page__lede">{{ $session->course?->title() }} · {{ $session->dateLabel() }}</p>
        </div>
    </header>

    <div class="ms-cols">
        <form method="POST" action="{{ route('admin.exams.store') }}" class="ms-card ms-admin-form" data-once novalidate>
            @csrf
            <input type="hidden" name="course_session_id" value="{{ $session->id }}">
            @include('admin.exams._form')
            <div class="ms-form-actions">
                <a href="{{ route('admin.sessions.trainees', $session) }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Set up the exam') }}</button>
            </div>
        </form>

        <aside class="ms-card ms-card--tint ms-cols__aside" aria-labelledby="next-title">
            <h2 class="ms-card__title" id="next-title">{{ __('What happens next') }}</h2>
            <ol class="ms-steps ms-steps--compact">
                <li><div><strong>{{ trans_choice('{0} The results sheet opens|{1} 1 trainee is put on the sheet|[2,*] :count trainees are put on the sheet', $session->enrollments_count) }}</strong><p class="ms-small ms-muted">{{ __('Everyone on the session’s list. People added later join with one click.') }}</p></div></li>
                <li><div><strong>{{ __('Type each score') }}</strong><p class="ms-small ms-muted">{{ __('Pass, fail and distinction are worked out for you from the marks above.') }}</p></div></li>
                <li><div><strong>{{ __('Upload the scanned papers') }}</strong><p class="ms-small ms-muted">{{ __('PDF or photo, one per trainee. Stored privately, and every view is logged.') }}</p></div></li>
            </ol>
            @if ($copiedFrom)
                <p class="ms-card__hint"><x-icon name="copy" />{{ __('Marks copied from this course’s last exam, on :date.', ['date' => $copiedFrom->exam_date->locale(app()->getLocale())->translatedFormat('j M Y')]) }}</p>
            @endif
        </aside>
    </div>
@endsection
