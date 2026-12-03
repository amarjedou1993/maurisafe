<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ReviewVerdict;
use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\ReviewComment;
use App\Models\User;
use App\Support\ListView;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reviewer comments inbox: every review in force, newest first. Opening the
 * trainee's result page marks its reviews as read.
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'show' => ['nullable', 'in:new,queries,all'],
            'q' => ['nullable', 'string', 'max:100'],
            'reviewer' => ['nullable', 'integer'],
            'course' => ['nullable', 'integer'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $show = $filters['show'] ?? 'new';

        $list = ListView::from($request, [
            'saved' => 'review_comments.created_at',
            'verdict' => 'verdict',
        ], 'saved', 'desc');

        $base = fn () => ReviewComment::current()
            ->whereHas('attempt')
            ->when($filters['reviewer'] ?? null, fn ($q, $id) => $q->where('reviewer_id', $id))
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->whereHas('attempt.examSession.courseSession', fn ($s) => $s->where('course_id', $id)))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('body', 'like', $like)->orWhereHas('attempt.trainee', fn ($t) => $t->where('full_name', 'like', $like)));
            })
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('review_comments.created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('review_comments.created_at', '<=', $d));

        $tabs = [
            'new' => fn ($q) => $q->whereNull('read_by_admin_at'),
            'queries' => fn ($q) => $q->where('verdict', ReviewVerdict::Query->value),
            'all' => fn ($q) => $q,
        ];

        $reviews = $list->paginate($tabs[$show]($base())
            ->with(['attempt.trainee', 'attempt.examSession.courseSession.course.translations', 'reviewer']));

        $counts = [];
        foreach ($tabs as $key => $tab) {
            $counts[$key] = $tab($base())->count();
        }

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'list' => $list,
            'filters' => $filters,
            'show' => $show,
            'counts' => $counts,
            'reviewers' => User::where('role', StaffRole::Reviewer)->orWhereHas('reviewComments')->orderBy('name')->get(['id', 'name']),
            'courses' => Course::with('translations')->ordered()->get(),
        ]);
    }

    /** Unread reviews, for the sidebar badge. */
    public static function unreadCount(): int
    {
        return ReviewComment::current()->whereNull('read_by_admin_at')->whereHas('attempt')->count();
    }
}
