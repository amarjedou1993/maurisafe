@extends('layouts.app')

@section('title', __('Dashboard'))

@section('content')
    <header class="ms-page__head">
        <div class="ms-stack ms-stack--sm">
            <span class="ms-eyebrow">{{ __('Back office') }}</span>
            <h1 class="ms-page__title">{{ __('Hello, :name', ['name' => Str::before(auth()->user()->name, ' ')]) }}</h1>
        </div>
        <span class="ms-badge ms-badge--success ms-badge--dot">{{ __('Two-step sign-in on') }}</span>
    </header>

    <section class="ms-grid" aria-label="{{ __('Key numbers') }}">
        @foreach ($stats as $stat)
            <div class="ms-stat">
                <span class="ms-stat__icon"><x-icon :name="$stat['icon']" /></span>
                <span class="ms-stat__value">{{ number_format($stat['value']) }}</span>
                <span class="ms-stat__label">{{ $stat['label'] }}</span>
            </div>
        @endforeach
    </section>

    <div class="ms-grid ms-grid--wide">
        <section class="ms-card">
            <div class="ms-card__head">
                <h2 class="ms-card__title">{{ __('What is coming') }}</h2>
                <span class="ms-badge ms-badge--accent">{{ __('Phase 1 of 6') }}</span>
            </div>
            <ol class="ms-steps">
                <li><div><strong>{{ __('Public website') }}</strong><p class="ms-small ms-muted">{{ __('New home, course pages, registration and contact forms.') }}</p></div></li>
                <li><div><strong>{{ __('Courses and sessions') }}</strong><p class="ms-small ms-muted">{{ __('Edit every course in English and Arabic, publish dates.') }}</p></div></li>
                <li><div><strong>{{ __('Exam papers') }}</strong><p class="ms-small ms-muted">{{ __('Record results and upload scanned papers privately.') }}</p></div></li>
                <li><div><strong>{{ __('Reviewer portal') }}</strong><p class="ms-small ms-muted">{{ __('Reviewers read passed papers and leave comments.') }}</p></div></li>
            </ol>
        </section>

        <section class="ms-card ms-card--flush">
            <div class="ms-card__head">
                <h2 class="ms-card__title">{{ __('Recent activity') }}</h2>
                @can('view-audit-log')
                    <a href="{{ route('admin.audit-log') }}" class="ms-small">{{ __('Full audit log') }}</a>
                @endcan
            </div>
            @if ($recent->isEmpty())
                <div class="ms-empty">
                    <span class="ms-empty__icon"><x-icon name="activity" /></span>
                    <h3>{{ __('Nothing yet') }}</h3>
                </div>
            @else
                <div class="ms-table-wrap">
                    <table class="ms-table">
                        <tbody>
                            @foreach ($recent as $log)
                                <tr>
                                    <td>@include('admin.partials.audit-action', ['action' => $log->action])</td>
                                    <td>{{ $log->user?->name ?? __('Unknown') }}</td>
                                    <td class="ms-table__nowrap ms-faint"><time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->diffForHumans() }}</time></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
@endsection
