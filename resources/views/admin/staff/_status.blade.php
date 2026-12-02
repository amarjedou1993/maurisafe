@php
    $status = $member->staffStatus();
    [$tone, $label] = match ($status) {
        'disabled' => ['neutral', __('Disabled')],
        'locked' => ['danger', __('Locked')],
        'pending' => ['warning', $member->last_login_at ? __('Two-step setup pending') : __('Invited')],
        default => ['success', __('Active')],
    };
@endphp
<span class="ms-status ms-status--{{ $tone }}">{{ $label }}</span>
