@extends('layouts.app')

@section('title', __('Edit exam'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.exams.index') }}">{{ __('Exams and results') }}</a></li>
    <li><a href="{{ route('admin.exams.show', $exam) }}">{{ $session->course?->title() }} · {{ $exam->exam_date->locale(app()->getLocale())->translatedFormat('j M Y') }}</a></li>
    <li><span aria-current="page">{{ __('Edit') }}</span></li>
@endsection

@section('content')
    @error('action')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Edit exam') }}</h1>
            <p class="ms-page__lede">{{ $session->course?->title() }} · {{ $session->dateLabel() }}</p>
        </div>
    </header>

    <div class="ms-stack ms-admin-form--narrow">
        <form method="POST" action="{{ route('admin.exams.update', $exam) }}" class="ms-card ms-admin-form" data-once data-dirty-guard novalidate>
            @csrf
            @method('PUT')
            @include('admin.exams._form')
            <div class="ms-form-actions">
                <a href="{{ route('admin.exams.show', $exam) }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Save changes') }}</button>
            </div>
        </form>

        <section class="ms-card ms-card--flush">
            <div class="ms-danger-zone @if ($marked > 0) ms-danger-zone--calm @endif">
                @if ($marked === 0)
                    <div><strong>{{ __('Delete this exam') }}</strong><p>{{ __('Only for an exam set up by mistake. It has no results or papers.') }}</p></div>
                    <button type="button" class="ms-btn ms-btn--danger ms-btn--sm" data-dialog-open="dlg-delete"><x-icon name="trash" />{{ __('Delete') }}</button>
                @else
                    <div><strong>{{ __('Kept on record') }}</strong><p>{{ __('An exam with results cannot be deleted.') }}</p></div>
                @endif
            </div>
        </section>
    </div>

    @if ($marked === 0)
        <dialog class="ms-dialog" id="dlg-delete" aria-labelledby="dlg-delete-title">
            <form method="POST" action="{{ route('admin.exams.destroy', $exam) }}" class="ms-dialog__body" data-once>
                @csrf
                @method('DELETE')
                <span class="ms-dialog__icon ms-dialog__icon--danger"><x-icon name="trash" /></span>
                <div class="ms-stack ms-stack--sm">
                    <h2 class="ms-dialog__title" id="dlg-delete-title">{{ __('Delete this exam?') }}</h2>
                    <p class="ms-muted ms-small">{{ __('The trainees stay on the session’s list. The audit log keeps a record of it.') }}</p>
                </div>
                <div class="ms-dialog__actions">
                    <button type="button" class="ms-btn ms-btn--outline" data-dialog-close>{{ __('Cancel') }}</button>
                    <button type="submit" class="ms-btn ms-btn--danger-solid">{{ __('Delete exam') }}</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
