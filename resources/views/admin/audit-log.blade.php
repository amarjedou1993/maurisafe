@extends('layouts.app')

@section('title', __('Audit log'))

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--sm">
            <span class="ms-eyebrow">{{ __('Settings') }}</span>
            <h1 class="ms-page__title">{{ __('Audit log') }}</h1>
            <p class="ms-muted">{{ __('Every sign-in and every touch of confidential data. Entries can never be edited or deleted.') }}</p>
        </div>
    </header>

    <form method="GET" class="ms-card">
        <div class="ms-grid">
            <div class="ms-field">
                <label class="ms-label" for="action">{{ __('Action') }}</label>
                <select class="ms-select" id="action" name="action">
                    <option value="">{{ __('All actions') }}</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? null) === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ms-field">
                <label class="ms-label" for="user">{{ __('Staff member') }}</label>
                <select class="ms-select" id="user" name="user">
                    <option value="">{{ __('Everyone') }}</option>
                    @foreach ($staff as $member)
                        <option value="{{ $member->id }}" @selected((int) ($filters['user'] ?? 0) === $member->id)>{{ $member->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="ms-field ms-mt-auto">
                <div class="ms-cluster">
                    <button type="submit" class="ms-btn ms-btn--primary">{{ __('Filter') }}</button>
                    <a href="{{ route('admin.audit-log') }}" class="ms-btn ms-btn--ghost">{{ __('Clear') }}</a>
                </div>
            </div>
        </div>
    </form>

    <section class="ms-card ms-card--flush">
        @if ($logs->isEmpty())
            <div class="ms-empty">
                <span class="ms-empty__icon"><x-icon name="activity" /></span>
                <h3>{{ __('No entries match') }}</h3>
                <p>{{ __('Try another action or staff member.') }}</p>
            </div>
        @else
            <div class="ms-table-wrap">
                <table class="ms-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('When') }}</th>
                            <th scope="col">{{ __('Action') }}</th>
                            <th scope="col">{{ __('Staff member') }}</th>
                            <th scope="col">{{ __('Record') }}</th>
                            <th scope="col">{{ __('Details') }}</th>
                            <th scope="col">{{ __('IP address') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="ms-table__nowrap"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->format('Y-m-d H:i:s') }}</time></td>
                                <td>@include('admin.partials.audit-action', ['action' => $log->action])</td>
                                <td>{{ $log->user?->name ?? '—' }}</td>
                                <td class="ms-faint ms-table__nowrap">{{ $log->auditable_type ? class_basename($log->auditable_type).' #'.$log->auditable_id : '—' }}</td>
                                <td class="ms-faint ms-mono ms-xsmall ms-ltr">{{ $log->new_values ? json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '' }}</td>
                                <td class="ms-faint ms-mono ms-xsmall ms-ltr">{{ $log->ip_address }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if ($logs->hasPages())
        <nav class="ms-cluster ms-cluster--between" aria-label="{{ __('Pages') }}">
            <span class="ms-small ms-faint">{{ __('Page :page of :last', ['page' => $logs->currentPage(), 'last' => $logs->lastPage()]) }}</span>
            <div class="ms-cluster">
                @if ($logs->previousPageUrl())<a class="ms-btn ms-btn--outline ms-btn--sm" href="{{ $logs->previousPageUrl() }}" rel="prev">{{ __('Newer') }}</a>@endif
                @if ($logs->nextPageUrl())<a class="ms-btn ms-btn--outline ms-btn--sm" href="{{ $logs->nextPageUrl() }}" rel="next">{{ __('Older') }}</a>@endif
            </div>
        </nav>
    @endif
@endsection
