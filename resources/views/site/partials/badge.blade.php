@if ($course->accreditation)
    <span class="ms-badge {{ $course->accreditation->badge() }}">{{ $course->accreditation->label() }}</span>
@endif
