{{-- Audit entries about one record, newest first. Needs $history. --}}
@php
    // "new → contacted" in the reader's language.
    $statusLabel = function ($value) {
        foreach ([\App\Enums\RegistrationStatus::class, \App\Enums\MessageStatus::class, \App\Enums\CourseStatus::class, \App\Enums\SessionStatus::class, \App\Enums\EnrollmentStatus::class] as $enum) {
            if (is_string($value) && ($case = $enum::tryFrom($value))) {
                return $case->label();
            }
        }
        return is_scalar($value) ? (string) $value : '';
    };
    // "pass (distinction)" → "Distinction", "fail" → "Fail".
    $resultLabel = function ($value) {
        if (! is_string($value)) {
            return '';
        }
        if (str_ends_with($value, '(distinction)')) {
            return __('Distinction');
        }

        return \App\Enums\ExamResult::tryFrom($value)?->label() ?? $value;
    };
@endphp
@if ($history->isEmpty())
    <div class="ms-empty ms-empty--compact"><span class="ms-empty__icon"><x-icon name="activity" /></span><h3>{{ __('Nothing yet') }}</h3></div>
@else
    <ol class="ms-timeline">
        @foreach ($history as $log)
            <li>
                @include('admin.partials.audit-action', ['action' => $log->action])
                <span class="ms-small">{{ $log->user?->name ?? __('Unknown') }}</span>
                @if (isset($log->new_values['status']) && is_string($log->new_values['status']))
                    <span class="ms-chip">@if (isset($log->old_values['status'])){{ $statusLabel($log->old_values['status']) }} <span class="ms-flip-rtl ms-inline-block">→</span> @endif{{ $statusLabel($log->new_values['status']) }}</span>
                @endif
                @if (isset($log->new_values['result']) && is_string($log->new_values['result']))
                    <span class="ms-chip">@if (isset($log->old_values['result'])){{ $resultLabel($log->old_values['result']) }} <span class="ms-flip-rtl ms-inline-block">→</span> @endif{{ $resultLabel($log->new_values['result']) }}@if (! empty($log->new_values['score'])) <span dir="ltr">{{ $log->new_values['score'] }}</span>@endif</span>
                @elseif (isset($log->new_values['attendance']) && is_string($log->new_values['attendance']))
                    <span class="ms-chip">{{ $statusLabel($log->new_values['attendance']) }}</span>
                @endif
                <time class="ms-small ms-faint" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('Y-m-d H:i:s') }}">{{ $log->created_at->locale(app()->getLocale())->diffForHumans() }}</time>
            </li>
        @endforeach
    </ol>
@endif
