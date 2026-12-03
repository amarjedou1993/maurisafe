<?php

namespace App\Http\Controllers\Review;

use App\Enums\ReviewVerdict;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\CourseTranslation;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\ReviewComment;
use App\Models\Trainee;
use App\Support\Audit;
use App\Support\ListView;
use App\Support\PaperWatermark;
use App\Support\ReviewScope;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * The reviewer's papers: the queue of passed trainees in their assigned
 * courses, the review screen, and the scan itself (view only, watermarked,
 * through a link that expires after a few minutes). Every opened paper is
 * written to the audit log.
 */
class PaperController extends Controller
{
    /** Minutes a link to a scan stays valid. */
    private const LINK_MINUTES = 5;

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'show' => ['nullable', 'in:to_review,reviewed,queries,all'],
            'q' => ['nullable', 'string', 'max:100'],
            'course' => ['nullable', 'integer'],
            'session' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $show = $filters['show'] ?? 'to_review';

        $examDate = fn () => ExamSession::select('exam_date')->whereColumn('exam_sessions.id', 'exam_attempts.exam_session_id');
        $list = ListView::from($request, [
            'date' => fn ($q, $dir) => $q->orderBy($examDate(), $dir),
            'name' => fn ($q, $dir) => $q->orderBy(Trainee::select('full_name')->whereColumn('trainees.id', 'exam_attempts.trainee_id'), $dir),
            'score' => fn ($q, $dir) => $q->orderByRaw('exam_attempts.score / nullif(exam_attempts.max_score, 0) '.$dir),
            'course' => fn ($q, $dir) => $q->orderBy(CourseTranslation::select('title')
                ->join('course_sessions', 'course_sessions.course_id', '=', 'course_translations.course_id')
                ->join('exam_sessions', 'exam_sessions.course_session_id', '=', 'course_sessions.id')
                ->whereColumn('exam_sessions.id', 'exam_attempts.exam_session_id')
                ->where('locale', app()->getLocale())->limit(1), $dir),
        ], 'date', 'desc');

        $base = fn () => ReviewScope::attempts($user)
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->whereHas('trainee', fn ($t) => $t->where('full_name', 'like', $like)->orWhere('company', 'like', $like))
                    ->orWhere('certificate_number', 'like', $like)
                    ->orWhereHas('examSession.courseSession', fn ($s) => $s->where('reference', 'like', $like)));
            })
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->whereHas('examSession.courseSession', fn ($s) => $s->where('course_id', $id)))
            ->when($filters['session'] ?? null, fn ($q, $id) => $q->whereHas('examSession', fn ($s) => $s->where('course_session_id', $id)))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereHas('examSession', fn ($s) => $s->whereDate('exam_date', '>=', $d)))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereHas('examSession', fn ($s) => $s->whereDate('exam_date', '<=', $d)));

        $tabs = [
            'to_review' => fn ($q) => ReviewScope::toReview($q, $user),
            'reviewed' => fn ($q) => ReviewScope::reviewed($q, $user, ReviewVerdict::Approved->value),
            'queries' => fn ($q) => ReviewScope::reviewed($q, $user, ReviewVerdict::Query->value),
            'all' => fn ($q) => $q,
        ];

        $attempts = $list->paginate(ReviewScope::withMine($tabs[$show]($base()), $user)
            ->with(['trainee', 'examSession.courseSession.course.translations']));

        $counts = [];
        foreach ($tabs as $key => $tab) {
            $counts[$key] = $tab($base())->count();
        }

        // Filter choices: only what this person may see.
        $sessionIds = ReviewScope::attempts($user)->join('exam_sessions', 'exam_sessions.id', '=', 'exam_attempts.exam_session_id')
            ->distinct()->pluck('exam_sessions.course_session_id');
        $sessions = CourseSession::withTrashed()->with('course.translations')->whereIn('id', $sessionIds)->orderByDesc('starts_on')->get();
        $courses = Course::with('translations')->whereIn('id', $sessions->pluck('course_id')->unique())->ordered()->get();

        return view('review.papers.index', compact('attempts', 'list', 'filters', 'show', 'counts', 'sessions', 'courses'));
    }

    public function show(Request $request, ExamAttempt $attempt): View
    {
        $user = $request->user();
        $this->authorizeAttempt($request, $attempt);

        $attempt->load(['trainee', 'examSession.courseSession.course.translations', 'currentPaper']);
        $paper = $attempt->currentPaper;
        $exam = $attempt->examSession;

        Audit::record('review.paper_opened', $attempt, [], array_filter([
            'trainee' => $attempt->trainee?->full_name,
            'paper' => $paper?->ulid,
            'portal' => 'review',
        ]));

        // My review and its earlier versions (a super admin sees every reviewer's).
        $versions = ReviewComment::where('exam_attempt_id', $attempt->id)
            ->when(! $user->isSuperAdmin(), fn ($q) => $q->where('reviewer_id', $user->id))
            ->with('reviewer')
            ->latest('id')
            ->get();
        $mine = $versions->first(fn ($c) => $c->is_current && $c->reviewer_id === $user->id);

        // Previous and next paper on the same exam that this person may see.
        $order = ReviewScope::attempts($user)->where('exam_session_id', $attempt->exam_session_id)
            ->join('trainees', 'trainees.id', '=', 'exam_attempts.trainee_id')
            ->orderBy('trainees.full_name')->pluck('exam_attempts.ulid')->values();
        $i = $order->search($attempt->ulid);

        return view('review.papers.show', [
            'attempt' => $attempt,
            'exam' => $exam,
            'paper' => $paper,
            'scanUrl' => $paper ? URL::temporarySignedRoute('review.papers.scan', now()->addMinutes(self::LINK_MINUTES), ['attempt' => $attempt, 'u' => $user->id, 'p' => $paper->ulid]) : null,
            'mine' => $mine,
            'versions' => $versions,
            'canWrite' => ReviewScope::canWrite($user),
            'position' => [$i === false ? 0 : $i + 1, $order->count()],
            'prev' => $i !== false && $i > 0 ? $order[$i - 1] : null,
            'next' => $i !== false && $i < $order->count() - 1 ? $order[$i + 1] : null,
            'remaining' => ReviewScope::toReview(ReviewScope::attempts($user), $user)->whereKeyNot($attempt->id)->count(),
            'watermark' => PaperWatermark::text($user),
        ]);
    }

    /**
     * The scan, view only. The link is signed for this person and this paper and
     * expires after a few minutes, so a copied address is of no use. Images go out
     * with the reviewer's name and the time drawn into the pixels.
     */
    public function scan(Request $request, ExamAttempt $attempt): Response
    {
        $user = $request->user();
        abort_unless($request->integer('u') === $user->id, 403);
        $this->authorizeAttempt($request, $attempt);

        $paper = $attempt->currentPaper()->first();
        abort_unless($paper && $paper->ulid === $request->query('p'), 404);

        $disk = Storage::disk($paper->disk);
        abort_unless($disk->exists($paper->path), 404);

        $headers = [
            'Content-Type' => $paper->mime_type,
            'Content-Disposition' => 'inline; filename="exam-paper.'.pathinfo($paper->path, PATHINFO_EXTENSION).'"',
            'Cache-Control' => 'no-store, private',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "frame-ancestors 'self'",
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        if (! $paper->isPdf() && ($marked = PaperWatermark::stamp($disk->get($paper->path), $paper->mime_type, PaperWatermark::text($user)))) {
            return response($marked, 200, $headers);
        }

        return $disk->response($paper->path, null, $headers, 'inline');
    }

    /** 404 (not 403) outside the reviewer's scope, so nobody can probe which papers exist. */
    private function authorizeAttempt(Request $request, ExamAttempt $attempt): void
    {
        if (! ReviewScope::allows($request->user(), $attempt)) {
            Audit::record('access_denied', $attempt, [], ['area' => 'review', 'path' => '/'.$request->path()]);
            abort(404);
        }
    }
}
