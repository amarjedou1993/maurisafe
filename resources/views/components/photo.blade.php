@props(['name', 'src' => null, 'alt' => '', 'icon' => 'shield', 'eager' => false])
{{--
    A site photo, or a quiet branded placeholder until the real one is supplied.
    To swap in a photo: save it as public/assets/img/photos/{name}.jpg (or .webp / .png).
    Outside production the placeholder shows that file name, so it is easy to see what goes where.
--}}
@php($url = $src ?? photo_url($name))
@if ($url)
    <img src="{{ $url }}" alt="{{ $alt }}" {{ $attributes->merge(['class' => 'ms-photo']) }} @unless ($eager) loading="lazy" @endunless decoding="async">
@else
    <div {{ $attributes->merge(['class' => 'ms-photo ms-photo--placeholder']) }} aria-hidden="true">
        <x-icon :name="$icon" class="ms-photo__icon" />
        @unless (app()->isProduction())
            <span class="ms-photo__label">photos/{{ $name }}.jpg</span>
        @endunless
    </div>
@endif
