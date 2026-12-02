@extends('layouts.app')

@section('title', __('Messages'))

@section('crumbs')
    <li><span>{{ __('Inbox') }}</span></li>
    <li><span aria-current="page">{{ __('Messages') }}</span></li>
@endsection

@php
    $current = $filters['status'] ?? '';
    $tabs = ['' => __('All')] + collect(\App\Enums\MessageStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $keep = array_filter(['q' => $filters['q'] ?? null]);
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Messages') }}</h1>
            <p class="ms-page__lede">{{ __('Questions from the contact form. Opening a message marks it as read.') }}</p>
        </div>
    </header>

    <div class="ms-stack">
        <nav class="ms-tabs" aria-label="{{ __('Filter by status') }}">
            @foreach ($tabs as $value => $label)
                <a class="ms-tabs__tab" href="{{ route('admin.messages.index', $keep + array_filter(['status' => $value])) }}" @if ($current === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count @if ($value === 'new' && $counts['new']) ms-tabs__count--hot @endif">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit>
                @if ($current !== '')<input type="hidden" name="status" value="{{ $current }}">@endif
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Name, company, subject or words in the message') }}" aria-label="{{ __('Search messages') }}">
                </div>
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
            </form>

            @if ($messages->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="mail" /></span>
                    @if ($keep || $current)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <a href="{{ route('admin.messages.index') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Show all messages') }}</a>
                    @else
                        <h3>{{ __('No messages yet') }}</h3>
                        <p>{{ __('Messages from the contact form land here.') }}</p>
                    @endif
                </div>
            @else
                <ul class="ms-msg-list">
                    @foreach ($messages as $m)
                        <li class="ms-msg-list__row @if ($m->status === \App\Enums\MessageStatus::New) is-new @endif">
                            <span class="ms-avatar ms-avatar--guest" aria-hidden="true">{{ name_initials($m->name) }}</span>
                            <a href="{{ route('admin.messages.show', $m) }}" class="ms-msg-list__main">
                                <span class="ms-msg-list__top">
                                    <strong dir="auto">{{ $m->name }}</strong>
                                    @if ($m->company)<span class="ms-faint" dir="auto">· {{ $m->company }}</span>@endif
                                </span>
                                <span class="ms-msg-list__subject" dir="auto">{{ $m->subject ?: __('No subject') }}</span>
                                <span class="ms-msg-list__excerpt" dir="auto">{{ Str::limit($m->message, 140) }}</span>
                            </a>
                            <span class="ms-msg-list__side">
                                <time datetime="{{ $m->created_at->toIso8601String() }}" title="{{ $m->created_at->format('Y-m-d H:i') }}">{{ $m->created_at->locale(app()->getLocale())->shortRelativeDiffForHumans() }}</time>
                                <span class="ms-status ms-status--{{ $m->status->tone() }}">{{ $m->status->label() }}</span>
                                @if ($m->notes_count)<span class="ms-note-count" title="{{ __('Notes') }}"><x-icon name="message" />{{ $m->notes_count }}</span>@endif
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        @include('admin.partials.pager', ['page' => $messages])
    </div>
@endsection
