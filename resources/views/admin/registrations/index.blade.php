@extends('layouts.app')

@section('title', __('Registrations'))

@section('crumbs')
    <li><span>{{ __('Inbox') }}</span></li>
    <li><span aria-current="page">{{ __('Registrations') }}</span></li>
@endsection

@php
    $current = $filters['status'] ?? '';
    $tabs = ['' => __('All')] + collect(\App\Enums\RegistrationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all();
    $active = collect($filters)->except('status')->filter()->isNotEmpty();
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Registrations') }}</h1>
            <p class="ms-page__lede">{{ __('Requests from the “Reserve a seat” form. Call each person back, then set where it stands.') }}</p>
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
                    <input class="ms-input" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('Name, company, phone or email') }}" aria-label="{{ __('Search requests') }}">
                </div>
                <select class="ms-select ms-toolbar__select" name="type" aria-label="{{ __('Request type') }}">
                    <option value="">{{ __('All request types') }}</option>
                    <option value="public_seat" @selected(($filters['type'] ?? null) === 'public_seat')>{{ __('Seat requests') }}</option>
                    <option value="private_session" @selected(($filters['type'] ?? null) === 'private_session')>{{ __('Private sessions') }}</option>
                </select>
                <select class="ms-select ms-toolbar__select" name="course" aria-label="{{ __('Course') }}">
                    <option value="">{{ __('All courses') }}</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}" @selected((int) ($filters['course'] ?? 0) === $course->id)>{{ $course->title() }}</option>
                    @endforeach
                </select>
                @include('admin.partials.date-range', ['label' => __('Received between')])
                <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide>{{ __('Filter') }}</button>
                @include('admin.partials.list-clear', ['clearUrl' => route('admin.registrations.index', array_filter(['status' => $current])), 'total' => $requests->total()])
            </form>

            @if ($requests->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="inbox" /></span>
                    @if ($active || $current)
                        <h3>{{ __('Nothing matches') }}</h3>
                        <p>{{ __('Try another word, status or course.') }}</p>
                        <a href="{{ route('admin.registrations.index') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Show all requests') }}</a>
                    @else
                        <h3>{{ __('No requests yet') }}</h3>
                        <p>{{ __('Requests from the “Reserve a seat” and contact forms land here.') }}</p>
                    @endif
                </div>
            @else
                <div>
                    <table class="ms-table ms-table--people ms-table--inbox ms-dt">
                        <thead>
                            <tr>
                                <th scope="col" class="ms-dt__w-check"><label class="ms-rowcheck"><input type="checkbox" data-check-all="bulk-ids" aria-label="{{ __('Select all on this page') }}"><span aria-hidden="true"></span></label></th>
                                @include('admin.partials.th', ['key' => 'name', 'label' => __('Person'), 'class' => 'ms-dt__w-person'])
                                <th scope="col">{{ __('Request') }}</th>
                                @include('admin.partials.th', ['key' => 'status', 'label' => __('Status'), 'class' => 'ms-dt__w-status'])
                                @include('admin.partials.th', ['key' => 'received', 'label' => __('Received'), 'class' => 'ms-dt__w-date'])
                                <th scope="col" class="ms-dt__w-arrow"><span class="ms-visually-hidden">{{ __('Open') }}</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $r)
                                <tr class="ms-row-link @if ($r->status === \App\Enums\RegistrationStatus::New) is-new @endif @if ($r->status === \App\Enums\RegistrationStatus::Declined) is-muted @endif">
                                    <td class="ms-dt__check"><label class="ms-rowcheck"><input type="checkbox" name="ids[]" value="{{ $r->id }}" form="bulk" data-check="bulk-ids" aria-label="{{ __('Select :name', ['name' => $r->full_name]) }}"><span aria-hidden="true"></span></label></td>
                                    <td>
                                        <a href="{{ route('admin.registrations.show', $r) }}" class="ms-person">
                                            <span class="ms-avatar ms-avatar--guest" aria-hidden="true">{{ name_initials($r->full_name) }}</span>
                                            <span class="ms-person__meta">
                                                <span class="ms-person__name ms-truncate" dir="auto">{{ $r->full_name }}</span>
                                                <span class="ms-person__email" dir="auto">{{ $r->company ?: $r->phone }}</span>
                                            </span>
                                        </a>
                                    </td>
                                    <td data-label="{{ __('Request') }}" class="ms-dt__main">
                                        <span class="ms-cell-stack">
                                            <span class="ms-strong ms-truncate">{{ $r->course?->title() ?? __('Any course') }}</span>
                                            <span class="ms-small ms-faint">
                                                @if ($r->isPrivate())
                                                    <span class="ms-badge ms-badge--info">{{ __('Private session') }}</span>
                                                @elseif ($r->session)
                                                    {{ $r->session->dateLabel() }}
                                                @endif
                                                · {{ trans_choice('{1} 1 person|[2,*] :count people', max(1, $r->participants)) }}
                                                @if ($r->notes_count)<span class="ms-note-count" title="{{ __('Notes') }}"><x-icon name="message" />{{ $r->notes_count }}</span>@endif
                                            </span>
                                        </span>
                                    </td>
                                    <td data-label="{{ __('Status') }}"><span class="ms-status ms-status--{{ $r->status->tone() }}">{{ $r->status->label() }}</span></td>
                                    <td data-label="{{ __('Received') }}" class="ms-muted">
                                        <time datetime="{{ $r->created_at->toIso8601String() }}" title="{{ $r->created_at->format('Y-m-d H:i') }}">{{ $r->created_at->locale(app()->getLocale())->diffForHumans() }}</time>
                                    </td>
                                    <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @include('admin.partials.pager', ['page' => $requests])
        </section>
    </div>

    @if ($requests->isNotEmpty())
        <form method="POST" action="{{ route('admin.registrations.bulk-status') }}" id="bulk" class="ms-bulkbar" data-bulkbar="bulk-ids" aria-label="{{ __('Selected requests') }}">
            @csrf @method('PUT')
            <span class="ms-bulkbar__count" data-bulk-count data-one="{{ __('1 selected') }}" data-many="{{ __(':count selected') }}">{{ __('Selected') }}</span>
            <span class="ms-bulkbar__label">{{ __('Mark as') }}</span>
            @foreach (\App\Enums\RegistrationStatus::cases() as $s)
                @continue($s === \App\Enums\RegistrationStatus::New)
                <button type="submit" name="status" value="{{ $s->value }}" class="ms-bulkbar__btn{{ $s === \App\Enums\RegistrationStatus::Contacted ? ' is-primary' : '' }}">{{ $s->label() }}</button>
            @endforeach
            <button type="button" class="ms-bulkbar__clear" data-bulk-clear>{{ __('Clear') }}</button>
        </form>
    @endif
@endsection
