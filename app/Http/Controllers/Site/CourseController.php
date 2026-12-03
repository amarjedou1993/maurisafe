<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Support\StructuredData;
use Illuminate\View\View;

class CourseController extends Controller
{
    public function index(): View
    {
        $courses = Course::published()->ordered()->with(['translations', 'upcomingSessions'])->get();

        return view('site.courses.index', [
            'sessions' => CourseSession::publicUpcoming()->with('course.translations')
                ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')
                ->orderBy('starts_on')->get(),
            'courses' => $courses,
            'schema' => StructuredData::graph(
                StructuredData::breadcrumbs([
                    __('Home') => localized_route('home'),
                    __('Training') => localized_route('courses.index'),
                ]),
                [
                    '@type' => 'ItemList',
                    'itemListElement' => $courses->values()->map(fn (Course $c, $i) => [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'url' => $c->url(),
                        'name' => $c->title(),
                    ])->all(),
                ],
            ),
        ]);
    }

    public function show(Course $course): View
    {
        // Drafts, archived and future-dated courses are not public. Signed-in back office
        // staff may still open them, as a preview with a banner (never indexed).
        $preview = ! Course::published()->whereKey($course->getKey())->exists();
        abort_if($preview && ! request()->user()?->role?->canAccessAdmin(), 404);

        $course->load(['translations', 'upcomingSessions']);

        return view('site.courses.show', [
            'course' => $course,
            'preview' => $preview,
            't' => $course->translation(),
            'sessions' => $course->upcomingSessions,
            'others' => Course::published()->ordered()->with('translations')->whereKeyNot($course->getKey())->limit(3)->get(),
            'schema' => StructuredData::graph(
                StructuredData::course($course),
                StructuredData::breadcrumbs([
                    __('Home') => localized_route('home'),
                    __('Training') => localized_route('courses.index'),
                    $course->title() => $course->url(),
                ]),
            ),
        ]);
    }
}
