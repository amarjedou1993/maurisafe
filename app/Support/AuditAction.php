<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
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
        'course.created' => ['Course created', 'book', 'success'],
        'course.updated' => ['Course edited', 'pencil', 'info'],
        'course.published' => ['Course published', 'globe', 'success'],
        'course.unpublished' => ['Course taken off the site', 'eye-off', 'warning'],
        'course.archived' => ['Course archived', 'archive', 'neutral'],
        'course.restored' => ['Course restored', 'refresh', 'info'],
        'course.deleted' => ['Course deleted', 'trash', 'danger'],
        'session.archived' => ['Session archived', 'archive', 'neutral'],
        'session.restored' => ['Session restored', 'refresh', 'info'],
        'session.created' => ['Session scheduled', 'calendar', 'success'],
        'session.updated' => ['Session changed', 'pencil', 'info'],
        'session.cancelled' => ['Session cancelled', 'x-circle', 'warning'],
        'session.deleted' => ['Session deleted', 'trash', 'danger'],
        'registration.status_changed' => ['Request status changed', 'inbox', 'info'],
        'registration.note_added' => ['Note added to a request', 'message', 'neutral'],
        'message.status_changed' => ['Message status changed', 'mail', 'info'],
        'message.note_added' => ['Note added to a message', 'message', 'neutral'],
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

    /**
     * Readable names of the courses, sessions, requests and messages a set of entries
     * acted on, keyed "type:id", in a few queries. Deleted rows are still named.
     *
     * @return array<string, array{0: string, 1: ?string}> label, link
     */
    public static function subjects(iterable $logs): array
    {
        $ids = [];
        foreach ($logs as $log) {
            if ($log->auditable_type && $log->auditable_id) {
                $ids[$log->auditable_type][] = $log->auditable_id;
            }
        }

        $out = [];
        $morph = fn (string $class) => (new $class)->getMorphClass();

        if ($list = $ids[$morph(Course::class)] ?? null) {
            Course::withTrashed()->with('translations')->whereIn('id', array_unique($list))->get()
                ->each(function (Course $c) use (&$out) {
                    $out[$c->getMorphClass().':'.$c->id] = [$c->title(), $c->trashed() ? null : route('admin.courses.edit', $c)];
                });
        }
        if ($list = $ids[$morph(CourseSession::class)] ?? null) {
            CourseSession::withTrashed()->with('course.translations')->whereIn('id', array_unique($list))->get()
                ->each(function (CourseSession $s) use (&$out) {
                    $label = ($s->course?->title() ?? __('Session')).' · '.$s->starts_on->locale(app()->getLocale())->translatedFormat('j M Y');
                    $out[$s->getMorphClass().':'.$s->id] = [$label, $s->trashed() ? null : route('admin.sessions.edit', $s)];
                });
        }
        if ($list = $ids[$morph(Registration::class)] ?? null) {
            Registration::whereIn('id', array_unique($list))->get(['id', 'full_name'])
                ->each(function (Registration $r) use (&$out) {
                    $out[$r->getMorphClass().':'.$r->id] = [$r->full_name, route('admin.registrations.show', $r)];
                });
        }
        if ($list = $ids[$morph(ContactMessage::class)] ?? null) {
            ContactMessage::whereIn('id', array_unique($list))->get(['id', 'name'])
                ->each(function (ContactMessage $m) use (&$out) {
                    $out[$m->getMorphClass().':'.$m->id] = [$m->name, route('admin.messages.show', $m)];
                });
        }

        return $out;
    }
}
