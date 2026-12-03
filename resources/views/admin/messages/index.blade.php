@extends('layouts.app')

@section('title', __('Messages'))

@section('crumbs')
    <li><span>{{ __('Inbox') }}</span></li>
    <li><span aria-current="page">{{ __('Messages') }}</span></li>
@endsection

@php
    $current = $filters['status'] ?? '';
    $tabs = ['' => __('All')] + collect(\App\Enums\MessageStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $active = collect($filters)->except('status')->filter()->isNotEmpty();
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
                <a class="ms-tabs__tab" href="{{ request()->fullUrlWithQuery(['status' => $value ?: null, 'page' => null]) }}" @if ($current === $value) aria-current="page" @endif>
                    {{ $label }} <span class="ms-tabs__count @if ($value === 'new' && $counts['new']) ms-tabs__count--hot @endif">{{ $counts[$value] }}</span>
                </a>
            @endforeach
        </nav>

        <section class="ms-card ms-card--flush">
            <form method="GET" class="ms-toolbar" role="search" data-auto-submit>
                @include('admin.partials.list-keep', ['also' => ['status']])
                <div class="ms-search">
                    <x-icon name="search" />
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Name, company, subject or words in the message') }}" aria-label="{{ __('Search messages') }}">
                </div>
                @include('admin.partials.date-range', ['label' => __('Received between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.messages.index', array_filter(['status' => $current])), 'total' => $messages->total()])
            </form>

            @if ($messages->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="mail" /></span>
                    @if ($active || $current)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <a href="{{ route('admin.messages.index') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Show all messages') }}</a>
                    @else
                        <h3>{{ __('No messages yet') }}</h3>
                        <p>{{ __('Messages from the contact form land here.') }}</p>
                    @endif
                </div>
            @else
                <table class="ms-table ms-table--people ms-table--inbox ms-dt">
                    <thead>
                        <tr>
                            @include('admin.partials.th', ['key' => 'name', 'label' => __('From'), 'class' => 'ms-dt__w-person'])
                            @include('admin.partials.th', ['key' => 'subject', 'label' => __('Message')])
                            @include('admin.partials.th', ['key' => 'status', 'label' => __('Status'), 'class' => 'ms-dt__w-status'])
                            @include('admin.partials.th', ['key' => 'received', 'label' => __('Received'), 'class' => 'ms-dt__w-date'])
                            <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($messages as $m)
                            <tr class="ms-row-link @if ($m->status === \App\Enums\MessageStatus::New) is-new @endif">
                                <td>
                                    <a href="{{ route('admin.messages.show', $m) }}" class="ms-person">
                                        <span class="ms-avatar ms-avatar--guest" aria-hidden="true">{{ name_initials($m->name) }}</span>
                                        <span class="ms-person__meta">
                                            <span class="ms-person__name ms-truncate" dir="auto">{{ $m->name }}</span>
                                            <span class="ms-person__email" dir="auto">{{ $m->company ?: ($m->email ?: $m->phone) }}</span>
                                        </span>
                                    </a>
                                </td>
                                <td data-label="{{ __('Message') }}" class="ms-dt__main">
                                    <span class="ms-cell-stack">
                                        <span class="ms-strong ms-truncate" dir="auto">{{ $m->subject ?: __('No subject') }}</span>
                                        <span class="ms-small ms-faint ms-truncate" dir="auto">{{ Str::limit($m->message, 160) }}</span>
                                    </span>
                                </td>
                                <td data-label="{{ __('Status') }}">
                                    <span class="ms-cell-stack">
                                        <span class="ms-status ms-status--{{ $m->status->tone() }}">{{ $m->status->label() }}</span>
                                        @if ($m->notes_count)<span class="ms-note-count" title="{{ __('Notes') }}"><x-icon name="message" />{{ $m->notes_count }}</span>@endif
                                    </span>
                                </td>
                                <td data-label="{{ __('Received') }}" class="ms-muted">
                                    <time datetime="{{ $m->created_at->toIso8601String() }}" title="{{ $m->created_at->format('Y-m-d H:i') }}">{{ $m->created_at->locale(app()->getLocale())->diffForHumans() }}</time>
                                </td>
                                <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif

            @include('admin.partials.pager', ['page' => $messages])
        </section>
    </div>
@endsection
