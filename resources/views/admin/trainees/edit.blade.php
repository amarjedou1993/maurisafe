@extends('layouts.app')

@section('title', __('Edit :name', ['name' => $trainee->full_name]))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.trainees.index') }}">{{ __('Trainees') }}</a></li>
    <li><a href="{{ route('admin.trainees.show', $trainee) }}" dir="auto">{{ $trainee->full_name }}</a></li>
    <li><span aria-current="page">{{ __('Edit') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title" dir="auto">{{ $trainee->full_name }}</h1>
            <p class="ms-page__lede">{{ __('Edit details. Results and papers are changed from each exam.') }}</p>
        </div>
    </header>

    <form method="POST" action="{{ route('admin.trainees.update', $trainee) }}" class="ms-card ms-admin-form ms-admin-form--narrow" data-once data-dirty-guard novalidate>
        @csrf
        @method('PUT')
        @include('admin.trainees._form')
        <div class="ms-form-actions">
            <a href="{{ route('admin.trainees.show', $trainee) }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
            <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Save changes') }}</button>
        </div>
    </form>
@endsection
