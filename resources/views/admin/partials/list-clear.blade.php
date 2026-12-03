{{-- "Clear filters" link and result count at the end of a toolbar. Needs $active (bool), $clearUrl and $total. --}}
<div class="ms-toolbar__end">
    @if ($active)
        <a href="{{ $clearUrl }}" class="ms-btn ms-btn--ghost ms-toolbar__clear"><x-icon name="close" />{{ __('Clear filters') }}</a>
    @endif
    <span class="ms-toolbar__count" aria-live="polite">{{ trans_choice('{0} No results|{1} 1 result|[2,*] :count results', $total, ['count' => number_format($total)]) }}</span>
</div>
