{{-- Review state of a paper. Needs $verdict (ReviewVerdict, its string value, or null for not reviewed yet). --}}
@php
    $v = $verdict instanceof \App\Enums\ReviewVerdict ? $verdict : \App\Enums\ReviewVerdict::tryFrom((string) $verdict);
@endphp
@if ($v)
    <span class="ms-verdict ms-verdict--{{ $v->value }}"><x-icon :name="$v->icon()" />{{ $v->label() }}</span>
@else
    <span class="ms-verdict ms-verdict--none"><x-icon name="clock" />{{ __('To review') }}</span>
@endif
