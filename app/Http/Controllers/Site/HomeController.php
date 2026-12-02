<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Support\StructuredData;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('site.home', [
            'sessions' => CourseSession::publicUpcoming()
                ->with('course.translations')
                ->orderBy('starts_on')
                ->limit(6)
                ->get(),
            'courses' => Course::published()->ordered()->with('translations')->get(),
            'schema' => StructuredData::graph(StructuredData::organization(), StructuredData::website()),
        ]);
    }
}
