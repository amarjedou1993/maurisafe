<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamResult;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ExamAttempt;
use App\Models\ExamPaper;
use App\Models\ReviewComment;
use App\Support\Audit;
use App\Support\PaperStore;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** One trainee's exam: the scanned paper beside the result, certificate number and history. */
class ResultController extends Controller
{
    public function show(ExamAttempt $attempt): View
    {
        $attempt->load(['trainee', 'examSession.courseSession.course.translations', 'papers.uploader', 'recorder']);
        $exam = $attempt->examSession;

        // Previous and next trainee on the same sheet, to mark one after another.
        $order = $exam->attempts()->join('trainees', 'trainees.id', '=', 'exam_attempts.trainee_id')
            ->orderBy('trainees.full_name')->pluck('exam_attempts.ulid')->values();
        $i = $order->search($attempt->ulid);

        // Reviewer feedback: every version, newest first. Opening this page marks new ones as read.
        $reviews = $attempt->reviewComments()->with('reviewer')->get();
        $unread = $reviews->where('is_current', true)->whereNull('read_by_admin_at');
        if ($unread->isNotEmpty()) {
            ReviewComment::whereKey($unread->modelKeys())->update(['read_by_admin_at' => now()]);
        }

        return view('admin.results.show', [
            'attempt' => $attempt,
            'exam' => $exam,
            'paper' => $attempt->papers->firstWhere('replaced_at', null),
            'position' => [$i + 1, $order->count()],
            'reviews' => $reviews,
            'unreadReviewIds' => $unread->modelKeys(),
            'prev' => $i > 0 ? $order[$i - 1] : null,
            'next' => $i !== false && $i < $order->count() - 1 ? $order[$i + 1] : null,
            'history' => AuditLog::with('user')
                ->where(fn ($q) => $q->where('auditable_type', $attempt->getMorphClass())->where('auditable_id', $attempt->getKey()))
                ->orWhere(fn ($q) => $q->where('auditable_type', (new ExamPaper)->getMorphClass())
                    ->whereIn('auditable_id', $attempt->papers->pluck('id')))
                ->orWhere(fn ($q) => $q->where('auditable_type', (new ReviewComment)->getMorphClass())
                    ->whereIn('auditable_id', $reviews->pluck('id')))
                ->latest('id')->limit(12)->get(),
        ]);
    }

    public function update(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $exam = $attempt->examSession;
        $data = $request->validate([
            'outcome' => ['required', 'in:score,absent,pending'],
            'score' => ['nullable', 'required_if:outcome,score', 'numeric', 'min:0', 'max:'.$exam->max_score, 'multiple_of:0.5'],
            'certificate_number' => ['nullable', 'string', 'max:60', Rule::unique('exam_attempts', 'certificate_number')->ignore($attempt)],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'score.required_if' => __('Enter the score, or choose Absent.'),
            'score.max' => __('A score cannot be more than :max.', ['max' => $exam->max_score]),
            'score.multiple_of' => __('Use whole or half marks, for example 12 or 12.5.'),
            'certificate_number.unique' => __('This certificate number is already given to another result.'),
        ], ['score' => __('score'), 'certificate_number' => __('certificate number')]);

        $score = $data['outcome'] === 'score' ? (float) $data['score'] : null;
        [$result, $distinction] = match ($data['outcome']) {
            'absent' => [ExamResult::Absent, false],
            'pending' => [ExamResult::Pending, false],
            default => $exam->grade($score),
        };
        $changed = ExamController::applyResult($attempt, $result, $distinction, $score, (float) $exam->max_score, $request);

        $certificate = filled($data['certificate_number'] ?? null) ? strtoupper(trim($data['certificate_number'])) : null;
        $notes = filled($data['notes'] ?? null) ? trim($data['notes']) : null;
        if ($certificate !== $attempt->certificate_number || $notes !== $attempt->notes) {
            $old = ['certificate_number' => $attempt->certificate_number, 'notes' => $attempt->notes ? 'yes' : null];
            $attempt->forceFill(['certificate_number' => $certificate, 'notes' => $notes])->save();
            Audit::record('result.details_changed', $attempt, $old, ['certificate_number' => $certificate, 'notes' => $notes ? 'yes' : null]);
            $changed = true;
        }

        return redirect()->route('admin.results.show', $attempt)->with('status', $changed ? __('Result saved.') : __('Nothing to change.'));
    }

    /** Upload the scanned paper, or a new scan that replaces it (the old file is kept). */
    public function upload(Request $request, ExamAttempt $attempt): RedirectResponse
    {
        $request->validate([
            'paper' => ['required', 'file', 'max:'.PaperStore::MAX_KB, 'mimetypes:'.implode(',', array_keys(PaperStore::MIMES)),
                // Check the bytes, not the name: a text file called .pdf is refused.
                function (string $attribute, mixed $file, \Closure $fail) {
                    $real = $file instanceof UploadedFile && $file->isValid()
                        ? (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()) : null;
                    if ($real !== null && ! array_key_exists($real, PaperStore::MIMES)) {
                        $fail(__('Upload a PDF, JPG or PNG file.'));
                    }
                }],
        ], [
            'paper.required' => __('Choose the scanned paper to upload.'),
            'paper.max' => __('The file is over 20 MB. Scan at 200 dpi, or save it as a smaller PDF.'),
            'paper.mimetypes' => __('Upload a PDF, JPG or PNG file.'),
            'paper.uploaded' => __('The file did not arrive. It may be over the server limit: try a smaller scan.'),
        ]);

        $paper = PaperStore::store($request->file('paper'), $attempt, $request->user());
        $replaced = $paper->getRelation('replaced');
        Audit::record($replaced ? 'paper.replaced' : 'paper.uploaded', $paper, $replaced ? ['paper' => $replaced->ulid] : [], [
            'trainee' => $attempt->trainee?->full_name,
            'file' => $paper->original_name,
            'size' => $paper->sizeLabel(),
        ]);

        $back = $request->input('back') === 'sheet'
            ? redirect(route('admin.exams.show', $attempt->exam_session_id).'#r-'.$attempt->ulid)
            : redirect()->route('admin.results.show', $attempt);

        return $back->with('status', $replaced
            ? __('New scan saved for :name. The old one is kept in the history.', ['name' => $attempt->trainee?->full_name])
            : __('Paper saved for :name.', ['name' => $attempt->trainee?->full_name]));
    }
}
