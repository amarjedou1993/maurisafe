{{-- Seats requested (not declined) against capacity. Needs $session (with requested_seats loaded, ideally). --}}
@php
    $seats = $session->seatsRequested();
    $capacity = (int) $session->capacity;
    $fill = $capacity > 0 ? min(100, (int) round($seats / $capacity * 100)) : 0;
@endphp
<div class="ms-seats" @if ($capacity) title="{{ __(':seats of :capacity seats requested', ['seats' => $seats, 'capacity' => $capacity]) }}" @endif>
    @if ($capacity)
        <span class="ms-seats__text">{!! __(':seats of :capacity seats', ['seats' => '<strong>'.$seats.'</strong>', 'capacity' => $capacity]) !!}</span>
        <svg class="ms-meter @if ($fill >= 90) ms-meter--full @elseif ($fill >= 60) ms-meter--warm @endif" viewBox="0 0 100 6" preserveAspectRatio="none" role="meter" aria-valuemin="0" aria-valuemax="{{ $capacity }}" aria-valuenow="{{ $seats }}" aria-label="{{ __('Seats requested') }}"><rect class="ms-meter__track" width="100" height="6" rx="3"/><rect class="ms-meter__fill" width="{{ max($fill, $seats ? 4 : 0) }}" height="6" rx="3"/></svg>
    @else
        <span class="ms-seats__text">{{ trans_choice('{0} No seats requested|{1} 1 seat requested|[2,*] :count seats requested', $seats) }}</span>
    @endif
</div>
