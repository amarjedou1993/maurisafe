{{-- One session in a list. Needs $session; $showCourse (default true) adds the course title. --}}
@php
    $showCourse ??= true;
    $start = $session->starts_on->locale(app()->getLocale());
    $days = (int) today()->diffInDays($session->starts_on, false);
    $cancelled = $session->status === \App\Enums\SessionStatus::Cancelled;
    $done = ! $cancelled && ($session->status === \App\Enums\SessionStatus::Completed || $session->isPast());
@endphp
<li class="ms-sessions__row @if ($cancelled || $done) is-muted @endif">
    <span class="ms-datechip @if ($cancelled) ms-datechip--off @endif" aria-hidden="true">
        <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
        <span class="ms-datechip__day">{{ $start->format('j') }}</span>
    </span>
    <div class="ms-sessions__main">
        <a href="{{ route('admin.sessions.edit', $session) }}" class="ms-sessions__title">
            {{ $showCourse ? ($session->course?->title() ?? __('Deleted course')) : $session->dateLabel() }}
        </a>
        <p class="ms-sessions__meta">
            @if ($showCourse)<span>{{ $session->dateLabel() }}</span>@endif
            @if ($session->start_time)<span dir="ltr">{{ substr((string) $session->start_time, 0, 5) }}</span>@endif
            <span>{{ $session->language->label() }}</span>
            <span>{{ $session->placeLabel() }}</span>
            @if ($session->is_public)
                <span class="ms-badge ms-badge--success">{{ __('Public') }}</span>
            @else
                <span class="ms-badge ms-badge--info">{{ __('Private') }}</span>
            @endif
            @if (($session->new_requests ?? 0) > 0)
                <span class="ms-badge ms-badge--accent">{{ trans_choice('{1} 1 new request|[2,*] :count new requests', $session->new_requests) }}</span>
            @endif
        </p>
    </div>
    @include('admin.sessions._seats')
    <span class="ms-sessions__when @if ($cancelled) ms-sessions__when--danger @endif">
        @if ($cancelled) {{ __('Cancelled') }}
        @elseif ($done) {{ __('Done') }}
        @elseif ($days === 0) {{ __('Today') }}
        @elseif ($days === 1) {{ __('Tomorrow') }}
        @else {{ trans_choice('{1} in 1 day|[2,*] in :count days', $days) }}
        @endif
    </span>
</li>
