@php
    [$class, $icon] = match ($member->role) {
        \App\Enums\StaffRole::SuperAdmin => ['ms-role--super', 'shield'],
        \App\Enums\StaffRole::Admin => ['ms-role--admin', 'settings'],
        \App\Enums\StaffRole::Reviewer => ['ms-role--reviewer', 'clipboard'],
    };
@endphp
<span class="ms-role {{ $class }}"><x-icon :name="$icon" />{{ $member->role->label() }}</span>
