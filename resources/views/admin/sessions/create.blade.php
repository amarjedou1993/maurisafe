@extends('layouts.app')

@section('title', __('Schedule a session'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.sessions.index') }}">{{ __('Sessions') }}</a></li>
    <li><span aria-current="page">{{ __('Schedule a session') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Schedule a session') }}</h1>
            <p class="ms-page__lede">{{ $copied ? __('Copied from another session. Choose the new dates.') : __('A public session of a published course appears on the site as soon as you save it.') }}</p>
        </div>
    </header>

    <form method="POST" action="{{ route('admin.sessions.store') }}" class="ms-card ms-admin-form ms-admin-form--narrow" data-once novalidate>
        @csrf
        @include('admin.sessions._form')
        <div class="ms-form-actions">
            <a href="{{ route('admin.sessions.index') }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
            <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="calendar" />{{ __('Schedule session') }}</button>
        </div>
    </form>
@endsection
