<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        // The sections themselves arrive in later phases; the counts already read the real tables.
        $stats = [
            ['label' => __('Published courses'), 'value' => DB::table('courses')->where('status', 'published')->whereNull('deleted_at')->count(), 'icon' => 'book'],
            ['label' => __('Trainees'), 'value' => DB::table('trainees')->whereNull('deleted_at')->count(), 'icon' => 'users'],
            ['label' => __('Exam papers on file'), 'value' => DB::table('exam_papers')->whereNull('replaced_at')->count(), 'icon' => 'file'],
            ['label' => __('New registration requests'), 'value' => DB::table('registrations')->where('status', 'new')->count(), 'icon' => 'inbox'],
        ];

        $recent = AuditLog::with('user')->latest('id')->limit(8)->get();

        return view('admin.dashboard', compact('stats', 'recent'));
    }
}
