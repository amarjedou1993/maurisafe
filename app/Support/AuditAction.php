<?php

namespace App\Support;

use App\Models\User;

/**
 * How an audit_logs action reads on screen: a plain-language label, an icon and a tone.
 *
 *   AuditAction::label('login_failed')   // "Failed sign-in"
 *   AuditAction::tone('account_locked')  // "danger"
 *
 * Unknown actions fall back to the raw action name, so a new Audit::record() call
 * never breaks the log; add it here to give it a proper label.
 */
class AuditAction
{
    /** action => [label, icon, tone] */
    private const MAP = [
        'login' => ['Signed in', 'logout', 'success'],
        'logout' => ['Signed out', 'logout', 'neutral'],
        'login_failed' => ['Failed sign-in', 'alert', 'warning'],
        'login_blocked' => ['Sign-in blocked', 'lock', 'warning'],
        'account_locked' => ['Account locked', 'lock', 'danger'],
        'access_denied' => ['Access denied', 'x-circle', 'warning'],
        'two_factor.enabled' => ['Two-step sign-in turned on', 'smartphone', 'success'],
        'two_factor.failed' => ['Wrong two-step code', 'smartphone', 'warning'],
        'two_factor.recovery_used' => ['Recovery code used', 'key', 'warning'],
        'two_factor.recovery_regenerated' => ['New recovery codes', 'key', 'info'],
        'password.changed' => ['Password changed', 'key', 'info'],
        'password.reset' => ['Password reset by email', 'key', 'info'],
        'password.reset_requested' => ['Password reset requested', 'mail', 'neutral'],
        'staff.created' => ['Staff member added', 'user-plus', 'success'],
        'staff.invited' => ['Invitation sent', 'mail', 'info'],
        'staff.updated' => ['Staff details changed', 'pencil', 'info'],
        'staff.deactivated' => ['Account disabled', 'power', 'warning'],
        'staff.reactivated' => ['Account enabled again', 'power', 'success'],
        'staff.password_reset' => ['Password reset by an admin', 'key', 'warning'],
        'staff.password_chosen' => ['Password chosen', 'key', 'success'],
        'staff.two_factor_reset' => ['Two-step sign-in reset', 'smartphone', 'warning'],
        'staff.unlocked' => ['Account unlocked', 'unlock', 'info'],
        'paper.viewed' => ['Exam paper viewed', 'file', 'info'],
        'result.changed' => ['Exam result changed', 'clipboard', 'warning'],
    ];

    public static function label(string $action): string
    {
        return isset(self::MAP[$action]) ? __(self::MAP[$action][0]) : $action;
    }

    public static function icon(string $action): string
    {
        return self::MAP[$action][1] ?? 'activity';
    }

    /** success, info, warning, danger or neutral */
    public static function tone(string $action): string
    {
        return self::MAP[$action][2] ?? 'neutral';
    }

    /** Every known action with its label, for the audit log filter. */
    public static function labels(iterable $actions): array
    {
        $out = [];
        foreach ($actions as $action) {
            $out[$action] = self::label($action);
        }
        asort($out);

        return $out;
    }

    /**
     * Names of the staff accounts a set of entries acted on (id => name), for
     * "Super Admin → Fatima" lines, in one query.
     */
    public static function targetNames(iterable $logs): array
    {
        $ids = [];
        foreach ($logs as $log) {
            if ($log->auditable_type === (new User)->getMorphClass() && $log->auditable_id && $log->auditable_id !== $log->user_id) {
                $ids[] = $log->auditable_id;
            }
        }

        return $ids ? User::whereIn('id', array_unique($ids))->pluck('name', 'id')->all() : [];
    }
}
