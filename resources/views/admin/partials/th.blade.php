{{-- A sortable column header. Needs $list (App\Support\ListView), $key and $label; optional $class. --}}
@php $state = $list->ariaSort($key); @endphp
<th scope="col" class="ms-th-sort {{ $class ?? '' }}" aria-sort="{{ $state }}">
    <a href="{{ $list->sortUrl($key) }}" class="ms-th-sort__link" @if ($state !== 'none') data-dir="{{ $list->dir }}" @endif>
        <span>{{ $label }}</span>
        <svg class="ms-th-sort__icon" viewBox="0 0 12 16" width="10" height="14" aria-hidden="true" focusable="false">
            <path class="ms-th-sort__up" d="M6 1 11 6.5H1z"/>
            <path class="ms-th-sort__down" d="M6 15 1 9.5h10z"/>
        </svg>
        @if ($state !== 'none')<span class="ms-visually-hidden">{{ $state === 'ascending' ? __('sorted A to Z, lowest first') : __('sorted Z to A, highest first') }}</span>@endif
    </a>
</th>
