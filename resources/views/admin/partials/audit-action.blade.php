@php
    $tone = match (true) {
        in_array($action, ['login_failed', 'two_factor.failed', 'access_denied', 'login_blocked'], true) => 'warning',
        $action === 'account_locked' => 'danger',
        in_array($action, ['login', 'two_factor.enabled'], true) => 'success',
        default => 'info',
    };
@endphp
<span class="ms-badge ms-badge--{{ $tone }} ms-mono">{{ $action }}</span>
