{{-- Calendar-style date: big day, short month. Expects $date (Carbon). --}}
@php($d = $date->copy()->locale(app()->getLocale()))
<time class="ms-date-chip" datetime="{{ $d->toDateString() }}" aria-hidden="true"><span class="ms-date-chip__day">{{ $d->translatedFormat('j') }}</span><span class="ms-date-chip__month">{{ $d->translatedFormat('M') }}</span></time>
