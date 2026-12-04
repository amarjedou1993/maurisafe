@php
    $status = $member->staffStatus();
    [$tone, $label] = match ($status) {
        'disabled' => ['neutral', __('Disabled')],
        'locked' => ['danger', __('Locked')],
        'pending' => ['warning', __('Invited')],
        default => ['success', __('Active')],
    };
@endphp
<span class="ms-status ms-status--{{ $tone }}">{{ $label }}</span>
