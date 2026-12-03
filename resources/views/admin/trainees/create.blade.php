@extends('layouts.app')

@section('title', __('Add a trainee'))

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    @if ($session)
        <li><a href="{{ route('admin.sessions.trainees', $session) }}">{{ $session->course?->title() }} · {{ $session->dateLabel() }}</a></li>
    @else
        <li><a href="{{ route('admin.trainees.index') }}">{{ __('Trainees') }}</a></li>
    @endif
    <li><span aria-current="page">{{ __('Add a trainee') }}</span></li>
@endsection

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Add a trainee') }}</h1>
            @if ($session)
                <p class="ms-page__lede">{{ __('They go straight onto the list of :course, :date.', ['course' => $session->course?->title(), 'date' => $session->dateLabel()]) }}</p>
            @endif
        </div>
    </header>

    <div class="ms-cols">
        <form method="POST" action="{{ route('admin.trainees.store') }}" class="ms-card ms-admin-form" data-once novalidate>
            @csrf
            @if ($session)<input type="hidden" name="session" value="{{ $session->id }}">@endif
            @include('admin.trainees._form')
            <div class="ms-form-actions">
                <a href="{{ $session ? route('admin.sessions.trainees', $session) : route('admin.trainees.index') }}" class="ms-btn ms-btn--ghost">{{ __('Cancel') }}</a>
                <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ $session ? __('Add to the list') : __('Add trainee') }}</button>
            </div>
        </form>

        <aside class="ms-card ms-card--tint ms-cols__aside" aria-labelledby="why-title">
            <h2 class="ms-card__title" id="why-title">{{ __('Kept private') }}</h2>
            <ol class="ms-steps ms-steps--compact">
                <li><div><strong>{{ __('Staff only') }}</strong><p class="ms-small ms-muted">{{ __('Trainee records never appear on the public site, in page titles or in web addresses.') }}</p></div></li>
                <li><div><strong>{{ __('No account for them') }}</strong><p class="ms-small ms-muted">{{ __('Trainees do not sign in. You keep their record and results here.') }}</p></div></li>
                <li><div><strong>{{ __('Every change is logged') }}</strong><p class="ms-small ms-muted">{{ __('Edits, results and paper views go to the audit log with who and when.') }}</p></div></li>
            </ol>
        </aside>
    </div>
@endsection
