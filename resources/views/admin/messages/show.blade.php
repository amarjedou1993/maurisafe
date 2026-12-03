@extends('layouts.app')

@section('title', $item->subject ?: $item->name)

@section('crumbs')
    <li><span>{{ __('Inbox') }}</span></li>
    <li><a href="{{ route('admin.messages.index') }}">{{ __('Messages') }}</a></li>
    <li><span aria-current="page" dir="auto">{{ $item->name }}</span></li>
@endsection

@section('content')
    <section class="ms-profile">
        <span class="ms-avatar ms-avatar--xl ms-avatar--guest" aria-hidden="true">{{ name_initials($item->name) }}</span>
        <div class="ms-profile__main">
            <div class="ms-cluster">
                <span class="ms-status ms-status--{{ $item->status->tone() }}">{{ $item->status->label() }}</span>
            </div>
            <h1 class="ms-page__title" dir="auto">{{ $item->name }}</h1>
            <p class="ms-profile__email">
                @if ($item->company)<span dir="auto">{{ $item->company }}</span> · @endif
                @if ($item->phone)<span dir="ltr">{{ $item->phone }}</span>@endif
                @if ($item->email) · <span dir="ltr">{{ $item->email }}</span>@endif
            </p>
        </div>
        @include('admin.partials.contact-actions', ['digits' => $item->phone ? $item->phoneDigits() : '', 'email' => $item->email])
    </section>

    <div class="ms-cols">
        <div class="ms-stack">
            <article class="ms-card ms-letter" aria-labelledby="msg-subject">
                <header class="ms-letter__head">
                    <h2 class="ms-letter__subject" id="msg-subject" dir="auto">{{ $item->subject ?: __('No subject') }}</h2>
                    <p class="ms-small ms-faint">{{ __('Sent :time, from the :language website.', ['time' => $item->created_at->locale(app()->getLocale())->translatedFormat('j M Y, H:i'), 'language' => __($locales[$item->locale]['name'] ?? $item->locale)]) }}</p>
                </header>
                <div class="ms-letter__body" dir="auto">
                    @foreach (preg_split('/\n\s*\n/', trim($item->message)) as $paragraph)
                        <p>{!! nl2br(e($paragraph)) !!}</p>
                    @endforeach
                </div>
                @if ($item->email)
                    <footer class="ms-letter__foot">
                        <a href="mailto:{{ $item->email }}?subject={{ rawurlencode('Re: '.($item->subject ?: 'Maurisafe')) }}" class="ms-btn ms-btn--primary ms-btn--sm"><x-icon name="mail" />{{ __('Reply by email') }}</a>
                        <span class="ms-small ms-faint">{{ __('Opens your email app. Mark it as answered here afterwards.') }}</span>
                    </footer>
                @endif
            </article>

            @include('admin.partials.notes', ['notes' => $item->notes, 'action' => route('admin.messages.notes', $item)])
        </div>

        <div class="ms-stack ms-cols__aside">
            @include('admin.partials.status-card', [
                'cases' => \App\Enums\MessageStatus::cases(),
                'current' => $item->status,
                'action' => route('admin.messages.status', $item),
                'handler' => $item->handler,
                'handledAt' => $item->handled_at,
            ])
            <section class="ms-card ms-card--flush" aria-labelledby="hist-title">
                <div class="ms-card__head"><h2 class="ms-card__title" id="hist-title">{{ __('History') }}</h2></div>
                @include('admin.partials.history', ['history' => $history])
            </section>
        </div>
    </div>
@endsection
