{{-- Small course photo, or the subject icon while there is none. Needs $course. --}}
@php $thumb = $course->imageUrl(); @endphp
<span class="ms-thumb {{ $class ?? '' }}" aria-hidden="true">
    @if ($thumb)
        <img src="{{ $thumb }}" alt="" loading="lazy" decoding="async">
    @else
        <x-icon :name="$course->icon()" />
    @endif
</span>
