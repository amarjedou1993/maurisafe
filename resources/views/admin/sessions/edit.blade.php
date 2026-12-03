@extends('layouts.app')

@php
    $course = $session->course;
    $courseTitle = $course?->title() ?? __('Deleted course');
    $start = $session->starts_on->locale(app()->getLocale());
    $onSite = $session->isOnPublicSite();
    $why = match (true) {
        $onSite => null,
        ! $session->is_public => __('Private session: never listed on the site.'),
        $session->status === \App\Enums\SessionStatus::Cancelled => __('Cancelled: removed from the site.'),
        $session->status === \App\Enums\SessionStatus::Completed, $session->starts_on->lt(today()) => __('Already started or finished: the site only lists future dates.'),
        ! $course?->isLive() => __('The course is not published, so its dates stay hidden.'),
        default => null,
    };
@endphp

@section('title', $courseTitle.' · '.$session->dateLabel())

@section('crumbs')
    <li><span>{{ __('Training') }}</span></li>
    <li><a href="{{ route('admin.sessions.index') }}">{{ __('Sessions') }}</a></li>
    <li><span aria-current="page">{{ $session->dateLabel() }}</span></li>
@endsection

@section('content')
    @error('action')
        <div class="ms-alert ms-alert--danger" role="alert"><x-icon name="alert" /><div>{{ $message }}</div></div>
    @enderror

    @if ($session->archived_at)
        <div class="ms-alert ms-alert--info"><x-icon name="archive" />
            <div class="ms-alert__row">
                <span>{{ __('This session is in the archive, so it is not in the Sessions list.') }}</span>
                <form method="POST" action="{{ route('admin.sessions.restore', $session) }}" data-once>@csrf<button type="submit" class="ms-btn ms-btn--outline ms-btn--sm"><x-icon name="refresh" />{{ __('Restore') }}</button></form>
            </div>
        </div>
    @endif

    <section class="ms-course-head">
        <span class="ms-datechip ms-datechip--lg @if ($session->status === \App\Enums\SessionStatus::Cancelled) ms-datechip--off @endif" aria-hidden="true">
            <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
            <span class="ms-datechip__day">{{ $start->format('j') }}</span>
        </span>
        <div class="ms-course-head__main">
            <div class="ms-cluster">
                <span class="ms-status ms-status--{{ $session->status->tone() }}">{{ $session->status->label() }}</span>
                @if ($onSite)
                    <span class="ms-badge ms-badge--success ms-badge--dot">{{ __('On the public site') }}</span>
                @else
                    <span class="ms-badge ms-badge--dot">{{ __('Not on the public site') }}</span>
                @endif
            </div>
            <h1 class="ms-page__title">{{ $courseTitle }}</h1>
            <p class="ms-muted">{{ $session->dateLabel() }} · {{ $session->language->label() }} · {{ $session->placeLabel() }}
                @if ($session->reference)· <span class="ms-mono" dir="ltr">{{ $session->reference }}</span>@endif</p>
            @if ($why)<p class="ms-small ms-faint"><x-icon name="info" class="ms-inline-icon" />{{ $why }}</p>@endif
        </div>
        <div class="ms-course-head__actions">
            @if ($onSite)
                <a href="{{ $course->url() }}#sessions" class="ms-btn ms-btn--outline" target="_blank" rel="noopener"><x-icon name="eye" />{{ __('View on the site') }}</a>
            @endif
            <a href="{{ route('admin.sessions.create', ['from' => $session->id]) }}" class="ms-btn ms-btn--outline"><x-icon name="copy" />{{ __('Schedule another like this') }}</a>
            @if (! $session->archived_at && $session->canBeArchived())
                <form method="POST" action="{{ route('admin.sessions.archive', $session) }}" data-once>
                    @csrf
                    <button type="submit" class="ms-btn ms-btn--outline"><x-icon name="archive" />{{ __('Move to archive') }}</button>
                </form>
            @endif
        </div>
    </section>

    @include('admin.sessions._tabs')

    <div class="ms-cols">
        <form method="POST" action="{{ route('admin.sessions.update', $session) }}" class="ms-card ms-admin-form" data-once novalidate>
            @csrf
            @method('PUT')
            @include('admin.sessions._form')
            <div class="ms-form-actions">
                <a href="{{ route('admin.sessions.index') }}" class="ms-btn ms-btn--ghost">{{ __('Back') }}</a>
                <button type="submit" class="ms-btn ms-btn--primary"><x-icon name="check" />{{ __('Save changes') }}</button>
            </div>
        </form>

        <div class="ms-stack ms-cols__aside">
            <section class="ms-card ms-card--flush" aria-labelledby="req-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="req-title">{{ __('Seat requests') }}</h2>
                        <p class="ms-card__sub">{{ __('From the “Reserve a seat” form.') }}</p>
                    </div>
                </div>
                <div class="ms-card__body ms-card__body--tight">@include('admin.sessions._seats')</div>
                @if ($requests->isEmpty())
                    <div class="ms-empty ms-empty--compact"><span class="ms-empty__icon"><x-icon name="inbox" /></span><h3>{{ __('No requests yet') }}</h3></div>
                @else
                    <ul class="ms-mini-list">
                        @foreach ($requests as $r)
                            <li>
                                <a href="{{ route('admin.registrations.show', $r) }}" class="ms-mini-list__link">
                                    <span class="ms-mini-list__main">
                                        <strong dir="auto">{{ $r->full_name }}</strong>
                                        <span class="ms-small ms-faint" dir="auto">{{ trans_choice('{1} 1 person|[2,*] :count people', max(1, $r->participants)) }}@if ($r->company) · {{ $r->company }}@endif</span>
                                    </span>
                                    <span class="ms-status ms-status--{{ $r->status->tone() }}">{{ $r->status->label() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="ms-card ms-card--flush" aria-labelledby="hist-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="hist-title">{{ __('History') }}</h2></div>
                @include('admin.partials.history', ['history' => $history])
                <div class="ms-danger-zone">
                    @if ($requests->isEmpty())
                        <div><strong>{{ __('Delete this session') }}</strong><p>{{ __('Only for a date added by mistake. It has no requests.') }}</p></div>
                        <button type="button" class="ms-btn ms-btn--danger ms-btn--sm" data-dialog-open="dlg-delete"><x-icon name="trash" />{{ __('Delete') }}</button>
                    @else
                        <div><strong>{{ __('Not running?') }}</strong><p>{{ __('Set the status to Cancelled and save. Requests stay linked to it.') }}</p></div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    @if ($requests->isEmpty())
        <dialog class="ms-dialog" id="dlg-delete" aria-labelledby="dlg-delete-title">
            <form method="POST" action="{{ route('admin.sessions.destroy', $session) }}" class="ms-dialog__body" data-once>
                @csrf
                @method('DELETE')
                <span class="ms-dialog__icon ms-dialog__icon--danger"><x-icon name="trash" /></span>
                <div class="ms-stack ms-stack--sm">
                    <h2 class="ms-dialog__title" id="dlg-delete-title">{{ __('Delete this session?') }}</h2>
                    <p class="ms-muted ms-small">{{ __('It disappears from the lists and the public site. The audit log keeps a record of it.') }}</p>
                </div>
                <div class="ms-dialog__actions">
                    <button type="button" class="ms-btn ms-btn--outline" data-dialog-close>{{ __('Cancel') }}</button>
                    <button type="submit" class="ms-btn ms-btn--danger-solid">{{ __('Delete session') }}</button>
                </div>
            </form>
        </dialog>
    @endif
@endsection
