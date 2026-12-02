{{-- One audit entry in a compact feed (dashboard). --}}
@php $tone = \App\Support\AuditAction::tone($log->action); @endphp
<li class="ms-feed__item">
    <span class="ms-feed__icon ms-tone--{{ $tone }}"><x-icon :name="\App\Support\AuditAction::icon($log->action)" /></span>
    <div class="ms-feed__main">
        <p class="ms-feed__what">{{ \App\Support\AuditAction::label($log->action) }}</p>
        <p class="ms-feed__who">{{ $log->user?->name ?? __('Unknown') }}
            @isset($targets[$log->auditable_id])
                @if ($log->auditable_type === (new \App\Models\User)->getMorphClass())
                    <x-icon name="arrow-right" class="ms-flip-rtl" /> {{ $targets[$log->auditable_id] }}
                @endif
            @endisset
            @isset($subjects[$log->auditable_type.':'.$log->auditable_id])
                <x-icon name="arrow-right" class="ms-flip-rtl" /> <span dir="auto">{{ Str::limit($subjects[$log->auditable_type.':'.$log->auditable_id][0], 40) }}</span>
            @endisset
        </p>
    </div>
    <time class="ms-feed__time" datetime="{{ $log->created_at->toIso8601String() }}" title="{{ $log->created_at->format('Y-m-d H:i') }}">{{ $log->created_at->locale(app()->getLocale())->shortRelativeDiffForHumans() }}</time>
</li>
