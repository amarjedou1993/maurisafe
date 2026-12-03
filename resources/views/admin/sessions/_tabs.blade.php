{{-- Session page tabs: details | trainees and exams. Needs $session; optional $traineeCount. --}}
@php $count = $traineeCount ?? $session->enrollments()->count(); @endphp
<nav class="ms-tabs ms-tabs--page" aria-label="{{ __('Session sections') }}">
    <a class="ms-tabs__tab" href="{{ route('admin.sessions.edit', $session) }}" @if (request()->routeIs('admin.sessions.edit')) aria-current="page" @endif>
        <x-icon name="calendar" />{{ __('Details') }}
    </a>
    <a class="ms-tabs__tab" href="{{ route('admin.sessions.trainees', $session) }}" @if (request()->routeIs('admin.sessions.trainees')) aria-current="page" @endif>
        <x-icon name="users" />{{ __('Trainees and exams') }} <span class="ms-tabs__count">{{ $count }}</span>
    </a>
</nav>
