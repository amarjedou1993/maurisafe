@extends('layouts.app')

@section('title', __('Add a staff member'))

@section('crumbs')
    <li><span>{{ __('Settings') }}</span></li>
    <li><a href="{{ route('admin.staff.index') }}">{{ __('Staff accounts') }}</a></li>
    <li><span aria-current="page">{{ __('Add a staff member') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--sm">
            <h1 class="ms-page__title">{{ __('Add a staff member') }}</h1>
        </div>
    </header>

    <div class="ms-cols">
        <form method="POST" action="{{ route('admin.staff.store') }}" class="ms-card ms-admin-form" data-once novalidate>
            @csrf
            @include('admin.staff._form')
            <div class="ms-form-actions">
                <a href="{{ route('admin.staff.index') }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="mail" />{{ __('Create account and send invitation') }}</button>
            </div>
        </form>

        <aside class="ms-card ms-card--tint ms-cols__aside" aria-labelledby="next-title">
            <h2 class="ms-card__title" id="next-title">{{ __('What happens next') }}</h2>
            <ol class="ms-steps ms-steps--compact">
                <li><div><strong>{{ __('They get an email') }}</strong><p class="ms-small ms-muted">{{ __('With a private link to choose their own password. You also get the link on screen, to share yourself if needed.') }}</p></div></li>
                <li><div><strong>{{ __('They choose a password') }}</strong><p class="ms-small ms-muted">{{ __('Nobody else ever knows it, not even you. The link expires after :days days.', ['days' => \App\Support\StaffAccess::linkDays()]) }}</p></div></li>
                <li><div><strong>{{ __('Later sign-ins use an emailed code') }}</strong><p class="ms-small ms-muted">{{ __('After their password, a 6-digit code goes to their email. Nothing to install.') }}</p></div></li>
                <li><div><strong>{{ __('They are in') }}</strong><p class="ms-small ms-muted">{{ __('Their status here turns to Active, and every action they take is in the audit log.') }}</p></div></li>
            </ol>
        </aside>
    </div>
@endsection
