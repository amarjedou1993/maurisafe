{{-- A training session as a ticket: tear-off date stub, course, details and a seat meter.
     Expects $session (with course.translations). Seats left are shown when a capacity is set. --}}
@php
    $d = $session->starts_on->copy()->locale(app()->getLocale());
    $cap = (int) $session->capacity;
    $taken = $cap > 0 ? min($cap, $session->seatsRequested()) : 0;
    $left = $cap > 0 ? $cap - $taken : null;
    $pct = $cap > 0 ? (int) round($taken / $cap * 100) : 0;
    $tight = $left !== null && $left <= 3;
    $span = $session->ends_on && ! $session->ends_on->isSameDay($session->starts_on) ? $session->dateLabel() : null;
@endphp
<a href="{{ localized_route('reserve', ['session' => $session->id]) }}" class="ms-ticket{{ ($float ?? false) ? ' ms-ticket--float' : '' }}">
    <time class="ms-ticket__stub" datetime="{{ $d->toDateString() }}">
        <span class="ms-ticket__month">{{ $d->translatedFormat('M') }}</span>
        <span class="ms-ticket__day">{{ $d->translatedFormat('j') }}</span>
        <span class="ms-ticket__dow">{{ $d->translatedFormat('D') }}</span>
    </time>
    <span class="ms-ticket__body">
        @isset($label)<span class="ms-overline ms-overline--sm">{{ $label }}</span>@else @include('site.partials.badge', ['course' => $session->course])@endisset
        <strong class="ms-ticket__title">{{ $session->course->title() }}</strong>
        <span class="ms-ticket__meta">
            @if ($span)<span><x-icon name="calendar" />{{ $span }}</span>@elseif ($session->course->durationLabel())<span><x-icon name="clock" />{{ $session->course->durationLabel() }}</span>@endif
            <span class="ms-langchip">{{ $session->language->label() }}</span>
        </span>
        @if ($left !== null)
            <svg class="ms-meter{{ $pct >= 50 ? ' ms-meter--hot' : '' }}" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true"><rect class="ms-meter__track" width="100" height="6" rx="3"/><rect class="ms-meter__fill" width="{{ max($pct, 3) }}" height="6" rx="3"/></svg>
        @endif
        <span class="ms-ticket__foot">
            @if ($left !== null)
                <span class="{{ $tight ? 'ms-ticket__tight' : '' }}">{{ $left === 0 ? __('Waiting list') : trans_choice(':count seat left|:count seats left', $left, ['count' => $left]) }}</span>
            @else
                <span>{{ $session->placeLabel() }}</span>
            @endif
            <span class="ms-ticket__go">{{ __('Reserve') }} <x-icon name="arrow-right" class="ms-flip-rtl" /></span>
        </span>
    </span>
    <span class="ms-visually-hidden">: {{ $session->course->title() }}, {{ $session->dateLabel() }}</span>
</a>
