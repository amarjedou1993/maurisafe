{{-- One session as a table row on the Sessions and Archive lists. Needs $session. --}}
@php
    $start = $session->starts_on->locale(app()->getLocale());
    $days = (int) today()->diffInDays($session->starts_on, false);
    $cancelled = $session->status === \App\Enums\SessionStatus::Cancelled;
    $done = ! $cancelled && ($session->status === \App\Enums\SessionStatus::Completed || $session->isPast());
    $courseTitle = $session->course?->title() ?? __('Deleted course');
@endphp
<tr class="ms-row-link @if ($cancelled || $done) is-muted @endif">
    <td class="ms-dt__when">
        <a href="{{ route('admin.sessions.edit', $session) }}" class="ms-dt__datecell">
            <span class="ms-datechip @if ($cancelled) ms-datechip--off @endif" aria-hidden="true">
                <span class="ms-datechip__month">{{ $start->translatedFormat('M') }}</span>
                <span class="ms-datechip__day">{{ $start->format('j') }}</span>
            </span>
            <span class="ms-person__meta">
                <span class="ms-strong ms-truncate">{{ $session->dateLabel() }}</span>
                <span class="ms-small ms-faint">
                    {{ $start->translatedFormat('l') }}@if ($session->start_time) · <span dir="ltr">{{ substr((string) $session->start_time, 0, 5) }}</span>@endif
                </span>
            </span>
        </a>
    </td>
    <td data-label="{{ __('Course') }}" class="ms-dt__main">
        <span class="ms-person__meta">
            <span class="ms-person__name ms-truncate" title="{{ $courseTitle }}">{{ $courseTitle }}</span>
            <span class="ms-dt__meta">
                <span>{{ $session->language->label() }}</span>
                <span class="ms-truncate" title="{{ $session->placeLabel() }}">{{ $session->placeLabel() }}</span>
                @if ($session->is_public)
                    <span class="ms-badge ms-badge--success">{{ __('Public') }}</span>
                @else
                    <span class="ms-badge ms-badge--info">{{ __('Private') }}</span>
                @endif
            </span>
        </span>
    </td>
    <td data-label="{{ __('Seats') }}" class="ms-dt__hide-md">@include('admin.sessions._seats')</td>
    <td data-label="{{ __('Status') }}">
        <span class="ms-cell-stack">
            <span class="ms-sessions__when @if ($cancelled) ms-sessions__when--danger @endif">
                @if ($cancelled) {{ __('Cancelled') }}
                @elseif ($done) {{ __('Done') }}
                @elseif ($days === 0) {{ __('Today') }}
                @elseif ($days === 1) {{ __('Tomorrow') }}
                @else {{ trans_choice('{1} in 1 day|[2,*] in :count days', $days) }}
                @endif
            </span>
            @if (($session->new_requests ?? 0) > 0)
                <span class="ms-badge ms-badge--accent">{{ trans_choice('{1} 1 new request|[2,*] :count new requests', $session->new_requests) }}</span>
            @endif
        </span>
    </td>
    <td class="ms-row-link__arrow"><x-icon name="chevron-right" class="ms-flip-rtl" /></td>
</tr>
