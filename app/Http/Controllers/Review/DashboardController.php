<?php

namespace App\Http\Controllers\Review;

use App\Enums\ReviewVerdict;
use App\Http\Controllers\Controller;
use App\Models\ExamSession;
use App\Models\ReviewComment;
use App\Models\ReviewerAssignment;
use App\Support\ReviewScope;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Reviewer portal home: what is waiting, what is assigned, what was done. */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $scope = fn () => ReviewScope::attempts($user);

        $counts = [
            'total' => $scope()->count(),
            'to_review' => ReviewScope::toReview($scope(), $user)->count(),
            'approved' => ReviewScope::reviewed($scope(), $user, ReviewVerdict::Approved->value)->count(),
            'queries' => ReviewScope::reviewed($scope(), $user, ReviewVerdict::Query->value)->count(),
        ];
        $counts['reviewed'] = $counts['approved'] + $counts['queries'];

        // Up next: papers waiting for this reviewer, scanned ones first, newest exams first.
        $next = ReviewScope::withMine(ReviewScope::toReview($scope(), $user), $user)
            ->with(['trainee', 'examSession.courseSession.course.translations'])
            ->orderByDesc('has_paper')
            ->orderByDesc(ExamSession::select('exam_date')->whereColumn('exam_sessions.id', 'exam_attempts.exam_session_id'))
            ->limit(5)
            ->get();

        // What is assigned, with progress for each line.
        $assignments = $user->isSuperAdmin() ? collect() : ReviewerAssignment::where('user_id', $user->id)
            ->with(['course.translations', 'session.course.translations'])
            ->get()
            ->map(function (ReviewerAssignment $a) use ($user) {
                $q = fn () => ReviewScope::attempts($user)->whereHas('examSession.courseSession', fn ($s) => $a->isWholeCourse()
                    ? $s->where('course_sessions.course_id', $a->course_id)
                    : $s->where('course_sessions.id', $a->course_session_id));
                $a->setAttribute('passed_count', $q()->count());
                $a->setAttribute('done_count', ReviewScope::reviewed($q(), $user)->count());

                return $a;
            })
            ->sortBy(fn ($a) => [$a->passed_count === $a->done_count ? 1 : 0, $a->courseModel()?->title()])
            ->values();

        $recent = ReviewComment::current()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('reviewer_id', $user->id))
            ->whereIn('exam_attempt_id', $scope()->select('exam_attempts.id'))
            ->with(['attempt.trainee', 'attempt.examSession.courseSession.course.translations', 'reviewer'])
            ->latest('id')
            ->limit(5)
            ->get();

        return view('review.dashboard', compact('counts', 'next', 'assignments', 'recent'));
    }
}
