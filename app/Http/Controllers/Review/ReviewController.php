<?php

namespace App\Http\Controllers\Review;

use App\Enums\ReviewVerdict;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\ReviewComment;
use App\Models\Trainee;
use App\Support\Audit;
use App\Support\ListView;
use App\Support\ReviewScope;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Saving a review, and the reviewer's own list of reviews. A review is never
 * edited in place: a change saves a new version and keeps the old one.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'verdict' => ['nullable', Rule::enum(ReviewVerdict::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'course' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $list = ListView::from($request, [
            'saved' => 'review_comments.created_at',
            'verdict' => 'verdict',
            'exam' => fn ($q, $dir) => $q->orderBy(ExamSession::select('exam_date')
                ->join('exam_attempts', 'exam_attempts.exam_session_id', '=', 'exam_sessions.id')
                ->whereColumn('exam_attempts.id', 'review_comments.exam_attempt_id')->limit(1), $dir),
        ], 'saved', 'desc');

        $base = fn () => ReviewComment::current()
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('reviewer_id', $user->id))
            ->whereIn('exam_attempt_id', ReviewScope::attempts($user)->select('exam_attempts.id'))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('body', 'like', $like)->orWhereHas('attempt.trainee', fn ($t) => $t->where('full_name', 'like', $like)));
            })
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->whereHas('attempt.examSession.courseSession', fn ($s) => $s->where('course_id', $id)))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('review_comments.created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('review_comments.created_at', '<=', $d));

        $reviews = $list->paginate($base()
            ->when($filters['verdict'] ?? null, fn ($q, $v) => $q->where('verdict', $v))
            ->with(['attempt.trainee', 'attempt.examSession.courseSession.course.translations', 'reviewer']));

        $counts = ['all' => $base()->count()];
        foreach (ReviewVerdict::cases() as $v) {
            $counts[$v->value] = $base()->where('verdict', $v->value)->count();
        }

        $courseIds = ReviewScope::attempts($user)->join('exam_sessions', 'exam_sessions.id', '=', 'exam_attempts.exam_session_id')
            ->join('course_sessions', 'course_sessions.id', '=', 'exam_sessions.course_session_id')
            ->distinct()->pluck('course_sessions.course_id');
        $courses = Course::with('translations')->whereIn('id', $courseIds)->ordered()->get();

        return view('review.reviews.index', compact('reviews', 'list', 'filters', 'counts', 'courses'));
    }

    public function store(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $user = $request->user();
        if (! ReviewScope::allows($user, $attempt)) {
            Audit::record('access_denied', $attempt, [], ['area' => 'review', 'path' => '/'.$request->path()]);
            abort(404);
        }
        abort_unless(ReviewScope::canWrite($user), 403);

        if (! $attempt->currentPaper()->exists()) {
            return back()->withErrors(['verdict' => __('The scan is not uploaded yet. You can review once Maurisafe adds it.')]);
        }

        $data = $request->validate([
            'verdict' => ['required', Rule::enum(ReviewVerdict::class)],
            'body' => ['nullable', 'required_if:verdict,query', 'string', 'max:3000'],
        ], [
            'verdict.required' => __('Choose Approve or Raise a query.'),
            'body.required_if' => __('Say what needs a second look, so the team can act on it.'),
        ], ['body' => __('comment')]);

        $verdict = ReviewVerdict::from($data['verdict']);
        $body = filled($data['body'] ?? null) ? trim($data['body']) : null;

        $saved = DB::transaction(function () use ($attempt, $user, $verdict, $body) {
            $current = ReviewComment::where('exam_attempt_id', $attempt->id)->where('reviewer_id', $user->id)
                ->where('is_current', true)->lockForUpdate()->first();

            if ($current && $current->verdict === $verdict && $current->body === $body) {
                return null;
            }

            $review = ReviewComment::create([
                'exam_attempt_id' => $attempt->id,
                'reviewer_id' => $user->id,
                'verdict' => $verdict,
                'body' => $body,
                'version' => ($current?->version ?? 0) + 1,
                'supersedes_id' => $current?->id,
                'is_current' => true,
            ]);
            $current?->update(['is_current' => false]);
            $review->setRelation('previous', $current);

            return $review;
        });

        if ($saved === null) {
            return $this->after($request, $attempt)->with('status', __('Nothing to change.'));
        }

        $previous = $saved->getRelation('previous');
        Audit::record(
            $previous ? 'review.changed' : ($verdict === ReviewVerdict::Query ? 'review.query_raised' : 'review.approved'),
            $saved,
            $previous ? ['verdict' => $previous->verdict->value, 'version' => $previous->version] : [],
            ['verdict' => $verdict->value, 'version' => $saved->version, 'trainee' => $attempt->trainee?->full_name, 'comment' => $body ? 'yes' : null],
        );

        $name = $attempt->trainee?->full_name;
        $message = match (true) {
            $previous !== null => __('Review of :name updated. The earlier version is kept.', ['name' => $name]),
            $verdict === ReviewVerdict::Query => __('Query on :name sent to the Maurisafe team.', ['name' => $name]),
            default => __(':name approved.', ['name' => $name]),
        };

        return $this->after($request, $attempt)->with('status', $message);
    }

    /** "Save and open next": the next paper still waiting for this reviewer, else back to the same paper. */
    private function after(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        if ($request->boolean('next')) {
            $user = $request->user();
            $next = ReviewScope::toReview(ReviewScope::attempts($user), $user)
                ->whereKeyNot($attempt->id)
                ->whereHas('currentPaper')
                ->orderByRaw('case when exam_attempts.exam_session_id = ? then 0 else 1 end', [$attempt->exam_session_id])
                ->orderByDesc(ExamSession::select('exam_date')->whereColumn('exam_sessions.id', 'exam_attempts.exam_session_id'))
                ->orderBy(Trainee::select('full_name')->whereColumn('trainees.id', 'exam_attempts.trainee_id'))
                ->first();

            if ($next) {
                return redirect()->route('review.papers.show', $next);
            }

            return redirect()->route('review.papers.index', ['show' => 'reviewed'])
                ->with('status', __('All caught up. Every paper assigned to you has a review.'));
        }

        return redirect()->route('review.papers.show', $attempt);
    }
}
