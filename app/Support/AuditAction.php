<?php

namespace App\Support;

use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ExamAttempt;
use App\Models\ExamPaper;
use App\Models\ExamSession;
use App\Models\Registration;
use App\Models\ReviewComment;
use App\Models\Trainee;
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
        'login_code.sent' => ['Sign-in code emailed', 'mail', 'neutral'],
        'login_code.failed' => ['Wrong or expired sign-in code', 'mail', 'warning'],
        'login_code.send_failed' => ['Sign-in code email failed', 'alert', 'danger'],
        'login_code.limited' => ['Too many sign-in codes asked for', 'mail', 'warning'],
        'device.remembered' => ['Device remembered for 30 days', 'smartphone', 'info'],
        'device.forgotten' => ['Remembered device forgotten', 'smartphone', 'neutral'],
        'staff.devices_forgotten' => ['Remembered devices forgotten by an admin', 'smartphone', 'warning'],
        // Older entries, from before sign-in codes were sent by email (Dec 2026).
        'two_factor.enabled' => ['Two-step sign-in turned on', 'smartphone', 'success'],
        'two_factor.failed' => ['Wrong two-step code', 'smartphone', 'warning'],
        'two_factor.recovery_used' => ['Recovery code used', 'key', 'warning'],
        'two_factor.recovery_regenerated' => ['New recovery codes', 'key', 'info'],
        'password.changed' => ['Password changed', 'key', 'info'],
        'account.name_changed' => ['Name changed', 'pencil', 'info'],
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
        'trainee.created' => ['Trainee added', 'user-plus', 'success'],
        'trainee.updated' => ['Trainee details changed', 'pencil', 'info'],
        'trainee.deleted' => ['Trainee deleted', 'trash', 'danger'],
        'trainee.enrolled' => ['Put on a session', 'calendar', 'success'],
        'trainee.unenrolled' => ['Taken off a session', 'x-circle', 'warning'],
        'enrollment.status_changed' => ['Attendance changed', 'users', 'info'],
        'exam.created' => ['Exam set up', 'award', 'success'],
        'exam.updated' => ['Exam changed', 'pencil', 'info'],
        'exam.deleted' => ['Exam deleted', 'trash', 'danger'],
        'result.recorded' => ['Exam result recorded', 'clipboard', 'success'],
        'result.changed' => ['Exam result changed', 'clipboard', 'warning'],
        'result.details_changed' => ['Certificate or notes changed', 'pencil', 'info'],
        'paper.uploaded' => ['Exam paper uploaded', 'upload', 'success'],
        'paper.replaced' => ['Exam paper replaced', 'refresh', 'warning'],
        'paper.viewed' => ['Exam paper viewed', 'file', 'info'],
        'paper.downloaded' => ['Exam paper downloaded', 'download', 'warning'],
        'review.paper_opened' => ['Paper opened by a reviewer', 'eye', 'info'],
        'review.approved' => ['Paper approved by a reviewer', 'check-circle', 'success'],
        'review.query_raised' => ['Reviewer raised a query', 'alert', 'warning'],
        'review.changed' => ['Review changed', 'pencil', 'info'],
        'reviewer.assigned' => ['Course given to a reviewer', 'clipboard', 'success'],
        'reviewer.unassigned' => ['Course taken from a reviewer', 'x-circle', 'neutral'],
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
        if ($list = $ids[$morph(Trainee::class)] ?? null) {
            Trainee::withTrashed()->whereIn('id', array_unique($list))->get(['id', 'ulid', 'full_name', 'deleted_at'])
                ->each(function (Trainee $t) use (&$out) {
                    $out[$t->getMorphClass().':'.$t->id] = [$t->full_name, $t->trashed() ? null : route('admin.trainees.show', $t)];
                });
        }
        if ($list = $ids[$morph(ExamSession::class)] ?? null) {
            ExamSession::with('courseSession.course.translations')->whereIn('id', array_unique($list))->get()
                ->each(function (ExamSession $e) use (&$out) {
                    $label = ($e->courseSession?->course?->title() ?? __('Exam')).' · '.$e->exam_date->locale(app()->getLocale())->translatedFormat('j M Y');
                    $out[$e->getMorphClass().':'.$e->id] = [$label, route('admin.exams.show', $e)];
                });
        }
        if ($list = $ids[$morph(ExamAttempt::class)] ?? null) {
            ExamAttempt::withTrashed()->with('trainee')->whereIn('id', array_unique($list))->get()
                ->each(function (ExamAttempt $a) use (&$out) {
                    $out[$a->getMorphClass().':'.$a->id] = [$a->trainee?->full_name ?? __('Trainee'), $a->trashed() ? null : route('admin.results.show', $a)];
                });
        }
        if ($list = $ids[$morph(ExamPaper::class)] ?? null) {
            ExamPaper::with('attempt.trainee')->whereIn('id', array_unique($list))->get()
                ->each(function (ExamPaper $p) use (&$out) {
                    $out[$p->getMorphClass().':'.$p->id] = [__('Paper of :name', ['name' => $p->attempt?->trainee?->full_name ?? '?']), $p->attempt && ! $p->attempt->trashed() ? route('admin.results.show', $p->attempt) : null];
                });
        }
        if ($list = $ids[$morph(ReviewComment::class)] ?? null) {
            ReviewComment::with('attempt.trainee')->whereIn('id', array_unique($list))->get()
                ->each(function (ReviewComment $c) use (&$out) {
                    $out[$c->getMorphClass().':'.$c->id] = [__('Review of :name', ['name' => $c->attempt?->trainee?->full_name ?? '?']), $c->attempt && ! $c->attempt->trashed() ? route('admin.results.show', $c->attempt).'#reviews' : null];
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
