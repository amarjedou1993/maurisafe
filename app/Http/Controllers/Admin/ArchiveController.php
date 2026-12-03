<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\CourseTranslation;
use App\Support\ListView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Archive: courses and sessions taken out of the everyday lists. Each can be
 * restored, or deleted for good while no request points at it.
 */
class ArchiveController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'in:courses,sessions'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $type = $filters['type'] ?? 'courses';
        $term = $filters['q'] ?? null;
        $like = $term ? '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%' : null;
        $title = fn (string $column) => fn ($q, $dir) => $q->orderBy(CourseTranslation::select('title')
            ->whereColumn('course_id', $column)->where('locale', app()->getLocale())->limit(1), $dir);

        $courses = fn () => Course::query()->where('status', CourseStatus::Archived)
            ->when($like, fn ($q) => $q->where(fn ($w) => $w->where('slug', 'like', $like)
                ->orWhereHas('translations', fn ($t) => $t->where('title', 'like', $like))));

        $sessions = fn () => CourseSession::query()
            ->where(fn (Builder $w) => $w->whereNotNull('archived_at')
                ->orWhereHas('course', fn ($c) => $c->where('status', CourseStatus::Archived)))
            ->when($like, fn ($q) => $q->where(fn ($w) => $w->where('reference', 'like', $like)
                ->orWhere('location', 'like', $like)->orWhere('city', 'like', $like)
                ->orWhereHas('course.translations', fn ($t) => $t->where('title', 'like', $like))));

        if ($type === 'courses') {
            $list = ListView::from($request, [
                'archived' => fn ($q, $dir) => $q->orderBy('archived_at', $dir)->orderBy('updated_at', $dir),
                'title' => $title('courses.id'),
                'sessions' => 'sessions_count',
                'requests' => 'registrations_count',
            ], 'archived', 'desc');
            $rows = $list->paginate($courses()->with('translations')->withCount(['sessions', 'registrations']));
        } else {
            $list = ListView::from($request, [
                'date' => 'starts_on',
                'course' => $title('course_sessions.course_id'),
                'requests' => 'registrations_count',
                'archived' => 'archived_at',
            ], 'date', 'desc');
            $rows = $list->paginate($sessions()->with('course.translations')->withCount('registrations'));
        }

        return view('admin.archive.index', [
            'type' => $type,
            'rows' => $rows,
            'list' => $list,
            'filters' => $filters,
            'counts' => ['courses' => $courses()->count(), 'sessions' => $sessions()->count()],
        ]);
    }
}
