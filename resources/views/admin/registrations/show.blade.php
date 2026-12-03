@extends('layouts.app')

@section('title', $registration->full_name)

@php
    $r = $registration;
    $course = $r->course;
@endphp

@section('crumbs')
    <li><span>{{ __('Inbox') }}</span></li>
    <li><a href="{{ route('admin.registrations.index') }}">{{ __('Registrations') }}</a></li>
    <li><span aria-current="page" dir="auto">{{ $r->full_name }}</span></li>
@endsection

@section('content')
    <section class="ms-profile">
        <span class="ms-avatar ms-avatar--xl ms-avatar--guest" aria-hidden="true">{{ name_initials($r->full_name) }}</span>
        <div class="ms-profile__main">
            <div class="ms-cluster">
                <span class="ms-status ms-status--{{ $r->status->tone() }}">{{ $r->status->label() }}</span>
                <span class="ms-badge {{ $r->isPrivate() ? 'ms-badge--info' : 'ms-badge--accent' }}">{{ $r->isPrivate() ? __('Private session') : __('Seat request') }}</span>
            </div>
            <h1 class="ms-page__title" dir="auto">{{ $r->full_name }}</h1>
            <p class="ms-profile__email">
                @if ($r->company)<span dir="auto">{{ $r->company }}</span> · @endif
                <span dir="ltr">{{ $r->phone }}</span>
                @if ($r->email) · <span dir="ltr">{{ $r->email }}</span>@endif
            </p>
        </div>
        @include('admin.partials.contact-actions', ['digits' => $r->phoneDigits(), 'email' => $r->email])
    </section>

    <div class="ms-cols">
        <div class="ms-stack">
            <section class="ms-card ms-card--flush" aria-labelledby="req-title">
                <div class="ms-card__head">
                    <div class="ms-card__titles">
                        <h2 class="ms-card__title" id="req-title">{{ __('What they asked for') }}</h2>
                        <p class="ms-card__sub">{{ __('Sent :time, from the :language website.', ['time' => $r->created_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i'), 'language' => __($locales[$r->locale]['name'] ?? $r->locale)]) }}</p>
                    </div>
                </div>
                <dl class="ms-dl ms-card__body">
                    <div>
                        <dt>{{ __('Course') }}</dt>
                        <dd>
                            @if ($course)
                                <a href="{{ route('admin.courses.edit', $course) }}">{{ $course->title() }}</a>
                            @else
                                {{ __('Any course') }}
                            @endif
                        </dd>
                    </div>
                    @if ($r->isPrivate())
                        @if ($r->preferred_dates)<div><dt>{{ __('Preferred dates') }}</dt><dd dir="auto">{{ $r->preferred_dates }}</dd></div>@endif
                        @if ($r->locationPreferenceLabel())<div><dt>{{ __('Location') }}</dt><dd>{{ $r->locationPreferenceLabel() }}</dd></div>@endif
                        @if ($r->trainingLanguageLabel())<div><dt>{{ __('Training language') }}</dt><dd>{{ $r->trainingLanguageLabel() }}</dd></div>@endif
                    @elseif ($session)
                        <div><dt>{{ __('Session') }}</dt><dd><a href="{{ route('admin.sessions.edit', $session) }}">{{ $session->dateLabel() }}</a> <span class="ms-faint">· {{ $session->language->label() }} · {{ $session->placeLabel() }}</span>
                            @if ($session->trashed())<span class="ms-badge">{{ __('Deleted') }}</span>@elseif ($session->status !== \App\Enums\SessionStatus::Scheduled)<span class="ms-badge">{{ $session->status->label() }}</span>@endif</dd></div>
                    @endif
                    <div><dt>{{ __('Participants') }}</dt><dd>{{ trans_choice('{1} 1 person|[2,*] :count people', max(1, $r->participants)) }}</dd></div>
                </dl>
                @if ($r->message)
                    <div class="ms-quote" dir="auto">
                        <x-icon name="message" />
                        <p>{{ $r->message }}</p>
                    </div>
                @endif
            </section>

            @include('admin.partials.notes', ['notes' => $r->notes, 'action' => route('admin.registrations.notes', $r)])
        </div>

        <div class="ms-stack ms-cols__aside">
            @include('admin.partials.status-card', [
                'cases' => \App\Enums\RegistrationStatus::cases(),
                'current' => $r->status,
                'action' => route('admin.registrations.status', $r),
                'handler' => $r->handler,
                'handledAt' => $r->handled_at,
            ])

            @if ($session && ! $r->isPrivate())
                <section class="ms-card" aria-labelledby="sess-title">
                    <div class="ms-card__head"><h2 class="ms-card__title" id="sess-title">{{ __('Session') }}</h2></div>
                    <div class="ms-stack ms-stack--sm">
                        <p class="ms-strong">{{ $session->dateLabel() }}</p>
                        @include('admin.sessions._seats')
                    </div>
                </section>
            @endif

            @if ($others->isNotEmpty())
                <section class="ms-card ms-card--flush" aria-labelledby="others-title">
                    <div class="ms-card__head"><h2 class="ms-card__title" id="others-title">{{ __('Other requests from them') }}</h2></div>
                    <ul class="ms-mini-list">
                        @foreach ($others as $o)
                            <li>
                                <a href="{{ route('admin.registrations.show', $o) }}" class="ms-mini-list__link">
                                    <span class="ms-mini-list__main">
                                        <strong>{{ $o->course?->title() ?? __('Any course') }}</strong>
                                        <span class="ms-small ms-faint">{{ $o->created_at->locale(app()->getLocale())->translatedFormat('j M Y') }}</span>
                                    </span>
                                    <span class="ms-status ms-status--{{ $o->status->tone() }}">{{ $o->status->label() }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <section class="ms-card ms-card--flush" aria-labelledby="hist-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="hist-title">{{ __('History') }}</h2></div>
                @include('admin.partials.history', ['history' => $history])
            </section>
        </div>
    </div>
@endsection
