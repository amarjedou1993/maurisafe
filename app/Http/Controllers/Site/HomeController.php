<?php

namespace App\Http\Controllers\Site;

use App\Enums\Accreditation;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Support\StructuredData;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $courses = Course::published()->ordered()->with('translations')->get();

        return view('site.home', [
            'sessions' => CourseSession::publicUpcoming()
                ->with('course.translations')
                ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')
                ->orderBy('starts_on')
                ->limit(6)
                ->get(),
            'courses' => $courses,
            'highfieldCount' => $courses->where('accreditation', Accreditation::Highfield)->count(),
            'schema' => StructuredData::graph(StructuredData::organization(), StructuredData::website()),
        ]);
    }
}
