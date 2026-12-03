<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExamPaper;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Streams a scanned exam paper. There is no public URL for any paper: every
 * view or download goes through here (admins only) and is written to the
 * audit log.
 */
class PaperController extends Controller
{
    public function show(Request $request, ExamPaper $paper): StreamedResponse
    {
        $download = $request->boolean('download');
        $disk = Storage::disk($paper->disk);
        abort_unless($disk->exists($paper->path), 404);

        // One "viewed" entry per person per paper per 10 minutes (the viewer reloads on resize).
        $recent = AuditLog::where('action', 'paper.viewed')->where('user_id', $request->user()->id)
            ->where('auditable_type', $paper->getMorphClass())->where('auditable_id', $paper->id)
            ->where('created_at', '>=', now()->subMinutes(10))->exists();
        if ($download || ! $recent) {
            Audit::record($download ? 'paper.downloaded' : 'paper.viewed', $paper, [], ['trainee' => $paper->attempt?->trainee?->full_name]);
        }

        $ext = pathinfo($paper->path, PATHINFO_EXTENSION);
        $name = 'exam-paper-'.$paper->ulid.'.'.$ext; // no personal data in the file name

        $response = $disk->response($paper->path, $name, [
            'Content-Type' => $paper->mime_type,
            'Cache-Control' => 'no-store, private',
            // Only our own pages may show it in a frame.
            'X-Frame-Options' => 'SAMEORIGIN',
            'Content-Security-Policy' => "frame-ancestors 'self'",
            'X-Robots-Tag' => 'noindex, nofollow',
        ], $download ? 'attachment' : 'inline');

        return $response;
    }
}
