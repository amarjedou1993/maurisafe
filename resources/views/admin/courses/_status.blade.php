{{-- Course status pill. "Scheduled" when published with a future publish date. --}}
@if ($course->status === \App\Enums\CourseStatus::Published && ! $course->isLive())
    <span class="ms-status ms-status--warning">{{ __('Scheduled') }}</span>
@elseif ($course->status === \App\Enums\CourseStatus::Published)
    <span class="ms-status ms-status--success">{{ __('On the site') }}</span>
@else
    <span class="ms-status ms-status--{{ $course->status->tone() }}">{{ $course->status->label() }}</span>
@endif
