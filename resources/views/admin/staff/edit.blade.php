@extends('layouts.app')

@section('title', __('Edit :name', ['name' => $member->name]))

@section('crumbs')
    <li><span>{{ __('Settings') }}</span></li>
    <li><a href="{{ route('admin.staff.index') }}">{{ __('Staff accounts') }}</a></li>
    <li><a href="{{ route('admin.staff.show', $member) }}">{{ $member->name }}</a></li>
    <li><span aria-current="page">{{ __('Edit details') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--sm">
            <h1 class="ms-page__title">{{ __('Edit details') }}</h1>
        </div>
    </header>

    <form method="POST" action="{{ route('admin.staff.update', $member) }}" class="ms-card ms-admin-form ms-admin-form--narrow" data-once novalidate>
        @csrf
        @method('PUT')
        @include('admin.staff._form')
        <div class="ms-form-actions">
            <a href="{{ route('admin.staff.show', $member) }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
            <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Save changes') }}</button>
        </div>
    </form>
@endsection
