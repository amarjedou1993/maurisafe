@extends('layouts.app')

@section('title', __('Audit log'))

@section('crumbs')
    <li><span>{{ __('Settings') }}</span></li>
    <li><span aria-current="page">{{ __('Audit log') }}</span></li>
@endsection

@php
    $targets = \App\Support\AuditAction::targetNames($logs);
    $subjects = \App\Support\AuditAction::subjects($logs);
    $userMorph = (new \App\Models\User)->getMorphClass();
    $filtered = ($filters['action'] ?? null) || ($filters['user'] ?? null);
    $days = $logs->getCollection()->groupBy(fn ($log) => $log->created_at->toDateString());
    $dayLabel = function (string $date) {
        $d = \Illuminate\Support\Carbon::parse($date)->locale(app()->getLocale());
        return match (true) {
            $d->isToday() => __('Today'),
            $d->isYesterday() => __('Yesterday'),
            default => $d->translatedFormat('l j F Y'),
        };
    };
    // Values worth showing as chips (ids and long blobs are left out).
    $chips = function ($log) {
        $out = [];
        foreach ((array) $log->new_values as $key => $value) {
            $old = $log->old_values[$key] ?? null;
            if (is_array($value)) { $value = implode(', ', $value); }
            if (is_array($old)) { $old = implode(', ', $old); }
            $value = str_contains((string) $value, '@') ? (string) $value : str_replace('_', ' ', (string) $value);
            $out[] = [str_replace('_', ' ', $key), $old !== null && $old !== '' ? str_replace('_', ' ', (string) $old).' → '.$value : $value];
        }
        return array_slice($out, 0, 4);
    };
@endphp

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--xs">
            <h1 class="ms-page__title">{{ __('Audit log') }}</h1>
            <p class="ms-page__lede">{{ __('Every sign-in and every touch of confidential data. Entries can never be edited or deleted.') }}</p>
        </div>
        <span class="ms-badge ms-badge--success ms-badge--dot">{{ __('Write-once record') }}</span>
    </header>

    <section class="ms-card ms-card--flush">
        <form method="GET" class="ms-filters" data-auto-submit aria-label="{{ __('Filter the log') }}">
            <select class="ms-select" id="action" name="action" aria-label="{{ __('Action') }}">
                <option value="">{{ __('All actions') }}</option>
                @foreach ($actions as $action => $label)
                    <option value="{{ $action }}" @selected(($filters['action'] ?? null) === $action)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="ms-select" id="user" name="user" aria-label="{{ __('Staff member') }}">
                <option value="">{{ __('Everyone') }}</option>
                @foreach ($staff as $member)
                    <option value="{{ $member->id }}" @selected((int) ($filters['user'] ?? 0) === $member->id)>{{ $member->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="ms-btn ms-btn--outline" data-auto-submit-hide><x-icon name="filter" />{{ __('Filter') }}</button>
            @if ($filtered)
                <a href="{{ route('admin.audit-log') }}" class="ms-btn ms-btn--ghost"><x-icon name="close" />{{ __('Clear') }}</a>
            @endif
            <span class="ms-filters__count">{{ trans_choice('{0} No entries|{1} 1 entry|[2,*] :count entries', $logs->total()) }}</span>
        </form>

        @if ($logs->isEmpty())
            <div class="ms-empty">
                <span class="ms-empty__icon"><x-icon name="activity" /></span>
                <h3>{{ $filtered ? __('No entries match') : __('Nothing logged yet') }}</h3>
                <p>{{ $filtered ? __('Try another action or staff member.') : __('Sign-ins and changes will be recorded here.') }}</p>
                @if ($filtered)<a href="{{ route('admin.audit-log') }}" class="ms-btn ms-btn--outline ms-btn--sm">{{ __('Clear filters') }}</a>@endif
            </div>
        @else
            <ol class="ms-log">
                @foreach ($days as $date => $entries)
                    <li>
                        <h2 class="ms-log__day"><time datetime="{{ $date }}">{{ $dayLabel($date) }}</time></h2>
                        <ol class="ms-log__rows">
                            @foreach ($entries as $log)
                                <li class="ms-log__row">
                                    <time class="ms-log__time" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('Y-m-d H:i:s') }}">{{ $log->created_at->format('H:i:s') }}</time>
                                    <div>@include('admin.partials.audit-action', ['action' => $log->action])</div>
                                    <div class="ms-log__who">
                                        @if ($log->user)
                                            <span class="ms-avatar ms-avatar--xs ms-avatar--{{ $log->user->role->value }}" aria-hidden="true">{{ $log->user->initials() }}</span>
                                            <span>{{ $log->user->name }}</span>
                                        @else
                                            <span class="ms-faint">{{ __('Unknown') }}</span>
                                        @endif
                                    </div>
                                    <div class="ms-log__details">
                                        @if ($log->auditable_type === $userMorph && isset($targets[$log->auditable_id]))
                                            <span class="ms-chip"><x-icon name="arrow-right" class="ms-flip-rtl" width="12" height="12" />{{ $targets[$log->auditable_id] }}</span>
                                        @elseif (isset($subjects[$log->auditable_type.':'.$log->auditable_id]))
                                            @php [$subjectLabel, $subjectUrl] = $subjects[$log->auditable_type.':'.$log->auditable_id]; @endphp
                                            @if ($subjectUrl)
                                                <a href="{{ $subjectUrl }}" class="ms-chip ms-chip--link"><x-icon name="arrow-right" class="ms-flip-rtl" width="12" height="12" /><span dir="auto">{{ Str::limit($subjectLabel, 48) }}</span></a>
                                            @else
                                                <span class="ms-chip"><span dir="auto">{{ Str::limit($subjectLabel, 48) }}</span></span>
                                            @endif
                                        @elseif ($log->auditable_type && $log->auditable_type !== $userMorph)
                                            <span class="ms-chip ms-ltr">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</span>
                                        @endif
                                        @foreach ($chips($log) as [$key, $value])
                                            <span class="ms-chip" title="{{ $key }}: {{ $value }}"><b>{{ $key }}</b> <span class="ms-ltr">{{ Str::limit($value, 40) }}</span></span>
                                        @endforeach
                                    </div>
                                    <span class="ms-log__ip">{{ $log->ip_address }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </li>
                @endforeach
            </ol>
        @endif
    </section>

    @if ($logs->hasPages())
        <nav class="ms-pager" aria-label="{{ __('Pages') }}">
            <span class="ms-small ms-faint">{{ __('Page :page of :last', ['page' => $logs->currentPage(), 'last' => $logs->lastPage()]) }}</span>
            <div class="ms-cluster">
                @if ($logs->previousPageUrl())<a class="ms-btn ms-btn--outline ms-btn--sm" href="{{ $logs->previousPageUrl() }}" rel="prev"><x-icon name="arrow-left" class="ms-flip-rtl" />{{ __('Newer') }}</a>@endif
                @if ($logs->nextPageUrl())<a class="ms-btn ms-btn--outline ms-btn--sm" href="{{ $logs->nextPageUrl() }}" rel="next">{{ __('Older') }}<x-icon name="arrow-right" class="ms-flip-rtl" /></a>@endif
            </div>
        </nav>
    @endif
@endsection
