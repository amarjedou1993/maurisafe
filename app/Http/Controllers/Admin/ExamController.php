<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamResult;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\CourseTranslation;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Support\Audit;
use App\Support\ListView;
use App\Support\Roster;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Exams: one per course session as a rule (the Highfield paper on the last
 * day). The results sheet takes every trainee's score at once and works out
 * pass, fail and distinction from the exam's own marking rules.
 */
class ExamController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'show' => ['nullable', 'in:to_mark,marked,all'],
            'course' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $show = $filters['show'] ?? 'to_mark';

        $list = ListView::from($request, [
            'date' => 'exam_date',
            'course' => fn ($q, $dir) => $q->orderBy(CourseTranslation::select('title')
                ->join('course_sessions', 'course_sessions.course_id', '=', 'course_translations.course_id')
                ->whereColumn('course_sessions.id', 'exam_sessions.course_session_id')
                ->where('locale', app()->getLocale())->limit(1), $dir),
            'trainees' => 'attempts_count',
        ], 'date', 'desc');

        $base = fn () => ExamSession::query()
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->whereHas('courseSession', fn ($s) => $s->where('course_id', $id)))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('exam_date', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('exam_date', '<=', $d))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('examiner_name', 'like', $like)
                    ->orWhereHas('courseSession', fn ($s) => $s->where('reference', 'like', $like)
                        ->orWhereHas('course.translations', fn ($t) => $t->where('title', 'like', $like)))
                    ->orWhereHas('attempts.trainee', fn ($t) => $t->where('full_name', 'like', $like)->orWhere('id_number', 'like', $like)));
            });

        $scopes = self::scopes();

        $exams = $list->paginate($base()
            ->tap($scopes[$show])
            ->with('courseSession.course.translations')
            ->withCount([
                'attempts',
                'attempts as marked_count' => fn ($q) => $q->where('result', '!=', ExamResult::Pending->value),
                'attempts as passed_count' => fn ($q) => $q->where('result', ExamResult::Pass->value),
                'attempts as distinction_count' => fn ($q) => $q->where('result', ExamResult::Pass->value)->where('with_distinction', true),
                'attempts as sat_count' => fn ($q) => $q->whereIn('result', [ExamResult::Pass->value, ExamResult::Fail->value]),
                'attempts as papers_count' => fn ($q) => $q->whereHas('papers', fn ($p) => $p->whereNull('replaced_at')),
            ]));

        $counts = [];
        foreach ($scopes as $key => $scope) {
            $counts[$key] = $base()->tap($scope)->count();
        }

        return view('admin.exams.index', [
            'exams' => $exams,
            'list' => $list,
            'filters' => $filters,
            'show' => $show,
            'counts' => $counts,
            'courses' => Course::with('translations')->ordered()->get(),
            // Sessions that ran (or run soon) with trainees but no exam yet.
            'waiting' => CourseSession::active()
                ->with('course.translations')
                ->where('status', '!=', SessionStatus::Cancelled)
                ->whereDate('starts_on', '<=', today()->addDays(14))
                ->whereDate('starts_on', '>=', today()->subMonths(3))
                ->whereHas('enrollments')
                ->whereDoesntHave('examSessions')
                ->withCount('enrollments')
                ->orderByDesc('starts_on')
                ->limit(6)
                ->get(),
        ]);
    }

    /** @return array<string, \Closure(Builder): mixed> */
    private static function scopes(): array
    {
        $pending = fn ($q) => $q->where('result', ExamResult::Pending->value);

        return [
            'to_mark' => fn (Builder $q) => $q->where(fn ($w) => $w->whereHas('attempts', $pending)->orWhereDoesntHave('attempts')),
            'marked' => fn (Builder $q) => $q->whereHas('attempts')->whereDoesntHave('attempts', $pending),
            'all' => fn (Builder $q) => $q,
        ];
    }

    public function create(Request $request): View|RedirectResponse
    {
        $session = CourseSession::with(['course.translations'])->withCount('enrollments')->find($request->integer('session'));
        if (! $session) {
            return redirect()->route('admin.sessions.index')
                ->with('status', __('Open a session first, then set up its exam from the Trainees tab.'));
        }

        // Same marking as this course's last exam, else the usual Highfield rules.
        $last = ExamSession::whereHas('courseSession', fn ($q) => $q->where('course_id', $session->course_id))->latest('exam_date')->first();
        $exam = new ExamSession([
            'course_session_id' => $session->id,
            'exam_date' => ($session->ends_on ?? $session->starts_on)->toDateString(),
            'max_score' => $last?->max_score ?? ExamSession::DEFAULT_MAX_SCORE,
            'pass_percent' => $last?->pass_percent ?? ExamSession::DEFAULT_PASS_PERCENT,
            'distinction_percent' => $last ? $last->distinction_percent : ExamSession::DEFAULT_DISTINCTION_PERCENT,
            'examiner_name' => $session->instructor_name,
        ]);
        $exam->setRelation('courseSession', $session);

        return view('admin.exams.create', ['exam' => $exam, 'session' => $session, 'copiedFrom' => $last]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $session = CourseSession::findOrFail($request->integer('course_session_id'));

        $exam = ExamSession::create($data + ['course_session_id' => $session->id, 'created_by' => $request->user()->getKey()]);
        $added = Roster::syncExam($exam->load('courseSession'));
        Audit::record('exam.created', $exam, [], $this->auditValues($exam));

        return redirect()->route('admin.exams.show', $exam)
            ->with('status', trans_choice('{0} Exam set up. Add trainees to the session to mark them here.|{1} Exam set up with 1 trainee. Enter the score when the papers are marked.|[2,*] Exam set up with :count trainees. Enter the scores when the papers are marked.', $added));
    }

    /** The results sheet. */
    public function show(ExamSession $exam): View
    {
        $exam->load('courseSession.course.translations');

        $attempts = $exam->attempts()
            ->with(['trainee', 'currentPaper'])
            ->join('trainees', 'trainees.id', '=', 'exam_attempts.trainee_id')
            ->orderBy('trainees.full_name')
            ->select('exam_attempts.*')
            ->get();

        $sat = $attempts->whereIn('result', [ExamResult::Pass, ExamResult::Fail]);

        return view('admin.exams.show', [
            'exam' => $exam,
            'attempts' => $attempts,
            'missing' => Roster::missingFrom($exam),
            'stats' => [
                'total' => $attempts->count(),
                'marked' => $attempts->filter(fn ($a) => $a->result->isMarked())->count(),
                'passed' => $attempts->where('result', ExamResult::Pass)->count(),
                'distinction' => $attempts->where('result', ExamResult::Pass)->where('with_distinction', true)->count(),
                'failed' => $attempts->where('result', ExamResult::Fail)->count(),
                'absent' => $attempts->where('result', ExamResult::Absent)->count(),
                'papers' => $attempts->filter(fn ($a) => $a->currentPaper)->count(),
                'average' => $sat->whereNotNull('score')->isNotEmpty() ? round($sat->whereNotNull('score')->avg(fn ($a) => $a->percent())) : null,
            ],
            'history' => AuditLog::with('user')->where('auditable_type', $exam->getMorphClass())
                ->where('auditable_id', $exam->getKey())->latest('id')->limit(8)->get(),
        ]);
    }

    /** Save the whole sheet: a score, or "absent", per trainee. */
    public function saveResults(Request $request, ExamSession $exam): RedirectResponse
    {
        $rows = $request->validate([
            'results' => ['required', 'array'],
            'results.*.score' => ['nullable', 'numeric', 'min:0', 'max:'.$exam->max_score, 'multiple_of:0.5'],
            'results.*.absent' => ['nullable', 'boolean'],
        ], [
            'results.*.score.max' => __('A score cannot be more than :max.', ['max' => $exam->max_score]),
            'results.*.score.min' => __('A score cannot be below 0.'),
            'results.*.score.numeric' => __('Enter the score as a number, for example 12.'),
            'results.*.score.multiple_of' => __('Use whole or half marks, for example 12 or 12.5.'),
        ])['results'];

        $attempts = $exam->attempts()->with('trainee')->get()->keyBy('ulid');
        $changed = 0;

        foreach ($rows as $ulid => $row) {
            $attempt = $attempts->get($ulid);
            if (! $attempt) {
                continue;
            }

            $score = isset($row['score']) && $row['score'] !== '' ? (float) $row['score'] : null;
            if (! empty($row['absent'])) {
                [$result, $distinction, $score] = [ExamResult::Absent, false, null];
            } elseif ($score === null) {
                [$result, $distinction] = [ExamResult::Pending, false];
            } else {
                [$result, $distinction] = $exam->grade($score);
            }

            if ($this->applyResult($attempt, $result, $distinction, $score, (float) $exam->max_score, $request)) {
                $changed++;
            }
        }

        return redirect()->route('admin.exams.show', $exam)
            ->with('status', trans_choice('{0} Nothing to change.|{1} 1 result saved.|[2,*] :count results saved.', $changed));
    }

    /** Add trainees who joined the session after the exam was set up. */
    public function sync(ExamSession $exam): RedirectResponse
    {
        $added = Roster::syncExam($exam->load('courseSession'));

        return redirect()->route('admin.exams.show', $exam)
            ->with('status', trans_choice('{0} Everyone on the list is already here.|{1} 1 trainee added to the sheet.|[2,*] :count trainees added to the sheet.', $added));
    }

    public function edit(ExamSession $exam): View
    {
        $exam->load('courseSession.course.translations');

        return view('admin.exams.edit', [
            'exam' => $exam,
            'session' => $exam->courseSession,
            'marked' => $exam->attempts()->whereNotNull('score')->count(),
        ]);
    }

    public function update(Request $request, ExamSession $exam): RedirectResponse
    {
        $data = $this->validated($request, $exam);
        $before = $this->auditValues($exam);
        $exam->fill($data)->save();
        $after = $this->auditValues($exam);

        $changed = array_keys(array_filter($after, fn ($v, $k) => ($before[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));
        if ($changed) {
            Audit::record('exam.updated', $exam, Arr::only($before, $changed), Arr::only($after, $changed));
        }

        // New marking rules: grade again every score already entered.
        $regraded = 0;
        if (array_intersect($changed, ['max_score', 'pass_percent', 'distinction_percent'])) {
            foreach ($exam->attempts()->whereNotNull('score')->get() as $attempt) {
                [$result, $distinction] = $exam->grade($attempt->score);
                if ($this->applyResult($attempt, $result, $distinction, $attempt->score, (float) $exam->max_score, $request)) {
                    $regraded++;
                }
            }
            $exam->attempts()->whereNull('score')->update(['max_score' => $exam->max_score]);
        }

        $message = $changed ? __('Changes saved.') : __('Nothing to change.');
        if ($regraded) {
            $message .= ' '.trans_choice('{1} 1 result changed with the new marks.|[2,*] :count results changed with the new marks.', $regraded);
        }

        return redirect()->route('admin.exams.show', $exam)->with('status', $message);
    }

    public function destroy(ExamSession $exam): RedirectResponse
    {
        if ($exam->attempts()->where(fn ($q) => $q->where('result', '!=', ExamResult::Pending->value)->orWhereHas('papers'))->exists()) {
            return back()->withErrors(['action' => __('This exam has results or papers on record, so it cannot be deleted.')]);
        }

        $sessionId = $exam->course_session_id;
        Audit::record('exam.deleted', $exam, $this->auditValues($exam->load('courseSession.course.translations')));
        $exam->attempts()->forceDelete();
        $exam->delete();

        return redirect()->route('admin.sessions.trainees', $sessionId)->with('status', __('Exam deleted.'));
    }

    /**
     * Write one result if it changed, with an audit entry. Shared by the sheet,
     * the single result page and re-grading.
     */
    public static function applyResult(ExamAttempt $attempt, ExamResult $result, bool $distinction, ?float $score, float $max, Request $request): bool
    {
        $same = $attempt->result === $result
            && $attempt->with_distinction === $distinction
            && $attempt->score === $score
            && (float) $attempt->max_score === $max;
        if ($same) {
            return false;
        }

        $before = self::resultValues($attempt);
        $first = ! $attempt->result->isMarked();

        $attempt->forceFill([
            'result' => $result,
            'with_distinction' => $distinction,
            'score' => $score,
            'max_score' => $max,
            'result_recorded_by' => $result->isMarked() ? $request->user()->getKey() : null,
            'result_recorded_at' => $result->isMarked() ? now() : null,
        ])->save();

        Audit::record($first && $result->isMarked() ? 'result.recorded' : 'result.changed', $attempt, $first ? [] : $before, self::resultValues($attempt));

        return true;
    }

    private static function resultValues(ExamAttempt $attempt): array
    {
        return [
            'result' => $attempt->result->value.($attempt->with_distinction ? ' (distinction)' : ''),
            'score' => $attempt->score !== null ? ExamSession::mark($attempt->score).'/'.ExamSession::mark($attempt->max_score) : null,
        ];
    }

    private function validated(Request $request, ?ExamSession $exam = null): array
    {
        $data = $request->validate([
            'course_session_id' => [$exam ? 'prohibited' : 'required', 'integer', Rule::exists('course_sessions', 'id')->whereNull('deleted_at')],
            'exam_date' => ['required', 'date_format:Y-m-d'],
            'title' => ['nullable', 'string', 'max:120'],
            'max_score' => ['required', 'integer', 'min:1', 'max:500'],
            'pass_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'has_distinction' => ['nullable', 'boolean'],
            'distinction_percent' => ['nullable', 'required_if_accepted:has_distinction', 'integer', 'min:1', 'max:100', 'gt:pass_percent'],
            'examiner_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:3000'],
        ], [
            'distinction_percent.gt' => __('The distinction mark must be above the pass mark.'),
            'distinction_percent.required_if_accepted' => __('Enter the distinction mark, or untick “Has a distinction grade”.'),
        ], [
            'max_score' => __('number of marks'),
            'pass_percent' => __('pass mark'),
            'distinction_percent' => __('distinction mark'),
            'exam_date' => __('exam date'),
        ]);

        if (! $request->boolean('has_distinction')) {
            $data['distinction_percent'] = null;
        }
        unset($data['has_distinction'], $data['course_session_id']);
        $data['title'] = filled($data['title'] ?? null) ? trim($data['title']) : null;

        return $data;
    }

    private function auditValues(ExamSession $exam): array
    {
        return [
            'course' => $exam->courseSession?->course?->translation('en')->title,
            'exam_date' => $exam->exam_date?->toDateString(),
            'title' => $exam->title,
            'max_score' => (string) $exam->max_score,
            'pass_percent' => (string) $exam->pass_percent,
            'distinction_percent' => $exam->distinction_percent ? (string) $exam->distinction_percent : null,
            'examiner' => $exam->examiner_name,
        ];
    }
}
