<?php

namespace App\Support;

use App\Enums\ExamResult;
use App\Models\ExamAttempt;
use App\Models\ReviewComment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * What a person may see in the reviewer portal. Enforced on the server for
 * every list, page and file, never only hidden in the interface.
 *
 * - A reviewer sees passed attempts in the courses or single sessions assigned
 *   to them, and nothing else (failed, absent or unmarked attempts never show).
 * - A super admin sees every passed attempt, read-only, to check what reviewers see.
 */
class ReviewScope
{
    /** Passed attempts this person may review. */
    public static function attempts(User $user): Builder
    {
        $query = ExamAttempt::query()
            ->where('exam_attempts.result', ExamResult::Pass->value)
            ->whereHas('trainee');

        if ($user->isSuperAdmin()) {
            return $query;
        }

        $assignments = $user->reviewerAssignments()->get(['course_id', 'course_session_id']);
        $courses = $assignments->pluck('course_id')->filter()->unique()->values()->all();
        $sessions = $assignments->pluck('course_session_id')->filter()->unique()->values()->all();

        if ($courses === [] && $sessions === []) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('examSession.courseSession', function (Builder $s) use ($courses, $sessions) {
            $s->where(function (Builder $w) use ($courses, $sessions) {
                if ($courses !== []) {
                    $w->whereIn('course_sessions.course_id', $courses);
                }
                if ($sessions !== []) {
                    $w->orWhereIn('course_sessions.id', $sessions);
                }
            });
        });
    }

    public static function allows(User $user, ExamAttempt $attempt): bool
    {
        return self::attempts($user)->whereKey($attempt->getKey())->exists();
    }

    /** Only reviewers write reviews; a super admin looks on. */
    public static function canWrite(User $user): bool
    {
        return $user->hasRole('reviewer');
    }

    /** Attempts with no review yet from this reviewer (for a super admin: from anyone). */
    public static function toReview(Builder $query, User $user): Builder
    {
        return $query->whereDoesntHave('currentReviews', fn ($r) => self::byViewer($r, $user));
    }

    /** Attempts reviewed by this reviewer (for a super admin: by anyone), optionally with a given verdict. */
    public static function reviewed(Builder $query, User $user, ?string $verdict = null): Builder
    {
        return $query->whereHas('currentReviews', fn ($r) => self::byViewer($r, $user)
            ->when($verdict, fn ($w, $v) => $w->where('verdict', $v)));
    }

    /** A reviewer counts their own reviews; a super admin counts everyone's. */
    private static function byViewer($query, User $user)
    {
        return $user->isSuperAdmin() ? $query : $query->where('reviewer_id', $user->getKey());
    }

    /** Adds my_verdict, my_reviewed_at and has_paper columns to an attempts query (a super admin sees the strongest verdict by anyone). */
    public static function withMine(Builder $query, User $user): Builder
    {
        $mine = fn (string $col) => ReviewComment::select($col)
            ->whereColumn('review_comments.exam_attempt_id', 'exam_attempts.id')
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('review_comments.reviewer_id', $user->getKey()))
            ->where('review_comments.is_current', true)
            // A query raised by anyone outranks an approval, for a super admin's view.
            ->orderByRaw("case review_comments.verdict when 'query' then 0 else 1 end")
            ->latest('review_comments.id')
            ->limit(1);

        return $query->select('exam_attempts.*')
            ->addSelect(['my_verdict' => $mine('verdict'), 'my_reviewed_at' => $mine('created_at')])
            ->withExists(['papers as has_paper' => fn ($p) => $p->whereNull('replaced_at')]);
    }
}
