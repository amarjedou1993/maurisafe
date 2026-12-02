<?php

namespace App\Http\Controllers\Review;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // Phase 5 fills this with the passed attempts in the reviewer's assigned courses.
        $assignments = DB::table('reviewer_assignments')->where('user_id', auth()->id())->count();

        return view('review.dashboard', compact('assignments'));
    }
}
