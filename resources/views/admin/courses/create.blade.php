@extends('layouts.app')

@section('title', __('Add a course'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.courses.index') }}">{{ __('Courses') }}</a></li>
    <li><span aria-current="page">{{ __('Add a course') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Add a course') }}</h1>
            <p class="ms-page__lede">{{ __('It is saved as a draft. Nothing appears on the public site until you publish it.') }}</p>
        </div>
    </header>

    <form method="POST" action="{{ route('admin.courses.store') }}" enctype="multipart/form-data" class="ms-card ms-admin-form ms-course-form" data-once data-dirty-guard novalidate>
        @csrf
        @include('admin.courses._form')
        <div class="ms-form-actions ms-form-actions--sticky">
            <a href="{{ route('admin.courses.index') }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
            <button type="submit" name="intent" value="draft" class="ms-btn ms-btn--outline"><x-icon name="check" />{{ __('Save as draft') }}</button>
            <button type="submit" name="intent" value="publish" class="ms-btn ms-btn--primary"><x-icon name="globe" />{{ __('Save and publish') }}</button>
        </div>
    </form>
@endsection
