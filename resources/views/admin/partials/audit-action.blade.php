@php
    $tone = match (true) {
        in_array($action, ['login_failed', 'two_factor.failed', 'access_denied', 'login_blocked'], true) => 'warning',
        $action === 'account_locked' => 'danger',
        in_array($action, ['login', 'two_factor.enabled', 'staff.created', 'staff.reactivated', 'staff.password_chosen'], true) => 'success',
        in_array($action, ['staff.deactivated', 'staff.two_factor_reset', 'staff.password_reset'], true) => 'warning',
        default => 'info',
    };
@endphp
<span class="ms-badge ms-badge--{{ $tone }} ms-mono">{{ $action }}</span>
