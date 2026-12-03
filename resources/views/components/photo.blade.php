@props(['name', 'src' => null, 'alt' => '', 'icon' => 'shield', 'eager' => false, 'sizes' => '(max-width: 720px) 100vw, 50vw'])
{{--
    A site photo, or branded artwork until one is supplied.
    To swap in a photo: save it as public/assets/img/photos/{name}.jpg (or .webp / .png).
    It replaces the stand-in stock photo (photos/stock/) automatically.
    The list of expected file names is in public/assets/img/photos/README.md.
--}}
@php
    $url = $src ?? photo_url($name);
    $srcset = $src ? null : photo_srcset($name);
    $stock = ! $src && photo_is_stock($name);
@endphp
@if ($url)
    <img src="{{ $url }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $sizes }}" @endif alt="{{ $alt }}" {{ $attributes->merge(['class' => 'ms-photo'.($stock ? ' ms-photo--stock' : '')]) }} @if ($eager) fetchpriority="high" @else loading="lazy" @endif decoding="async">
@else
    <div {{ $attributes->merge(['class' => 'ms-photo ms-photo--placeholder']) }} aria-hidden="true" data-photo="{{ $name }}">
        <span class="ms-photo__grid"></span>
        <svg class="ms-photo__shield" viewBox="0 0 530 633" fill="none"><path d="M266 18 288 25 506 102V215C506 402 424 532 270 606Q266 608 262 606C108 532 24 402 24 215V102L244 25Z" stroke="currentColor" stroke-width="2"/><path d="M266 70 450 135V215C450 370 384 478 266 540 148 478 80 370 80 215V135Z" stroke="currentColor" stroke-width="1.5"/></svg>
        <span class="ms-photo__icon-wrap"><x-icon :name="$icon" class="ms-photo__icon" /></span>
    </div>
@endif
