{{-- "From – to" date filter for a toolbar. Needs $filters; optional $label. --}}
<div class="ms-daterange" role="group" aria-label="{{ $label ?? __('Dates') }}">
    <x-icon name="calendar" />
    <input class="ms-daterange__input" type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="{{ __('From') }}" title="{{ __('From') }}" @if (filled($filters['to'] ?? null)) max="{{ $filters['to'] }}" @endif>
    <span class="ms-daterange__dash" aria-hidden="true">–</span>
    <input class="ms-daterange__input" type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="{{ __('To') }}" title="{{ __('To') }}" @if (filled($filters['from'] ?? null)) min="{{ $filters['from'] }}" @endif>
</div>
