<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ExamResult;
use App\Enums\IdType;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ExamAttempt;
use App\Models\Trainee;
use App\Support\Audit;
use App\Support\ListView;
use App\Support\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Trainees: the people who take the courses. Records kept by staff (trainees
 * never sign in). Personal data, so never shown on the public site.
 */
class TraineeController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'course' => ['nullable', 'integer'],
            'result' => ['nullable', 'in:distinction,pass,fail,pending,absent,none'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);

        $list = ListView::from($request, [
            'added' => 'created_at',
            'name' => 'full_name',
            'company' => 'company',
        ], 'added', 'desc');

        $trainees = $list->paginate(Trainee::query()
            ->search($filters['q'] ?? null)
            ->when($filters['company'] ?? null, fn ($q, $c) => $q->where('company', $c))
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->whereHas('enrollments.session', fn ($s) => $s->where('course_id', $id)))
            ->when($filters['result'] ?? null, function ($q, $result) {
                match ($result) {
                    'none' => $q->whereDoesntHave('attempts'),
                    'distinction' => $q->whereHas('attempts', fn ($a) => $a->where('result', ExamResult::Pass)->where('with_distinction', true)),
                    default => $q->whereHas('attempts', fn ($a) => $a->where('result', $result)),
                };
            })
            ->with(['latestAttempt.examSession.courseSession.course.translations'])
            ->withCount('enrollments'));

        return view('admin.trainees.index', [
            'trainees' => $trainees,
            'list' => $list,
            'filters' => $filters,
            'total' => Trainee::count(),
            'courses' => Course::with('translations')->ordered()->get(),
            'companies' => Trainee::whereNotNull('company')->where('company', '!=', '')->distinct()->orderBy('company')->limit(200)->pluck('company'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.trainees.create', [
            'trainee' => new Trainee(['id_type' => IdType::NationalId, 'nationality' => 'Mauritanian']),
            'session' => CourseSession::with('course.translations')->find($request->integer('session')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $trainee = Trainee::create($data + ['created_by' => $request->user()->getKey()]);
        Audit::record('trainee.created', $trainee, [], $this->auditValues($trainee));

        // Added from a session's list: put them on it straight away.
        if ($session = CourseSession::find($request->integer('session'))) {
            Roster::enrol($session, $trainee, $request->user());

            return redirect()->route('admin.sessions.trainees', $session)
                ->with('status', __(':name added to the list.', ['name' => $trainee->full_name]));
        }

        return redirect()->route('admin.trainees.show', $trainee)->with('status', __('Trainee added.'));
    }

    public function show(Trainee $trainee): View
    {
        $trainee->load([
            'enrollments' => fn ($q) => $q->with('session.course.translations')
                ->join('course_sessions', 'course_sessions.id', '=', 'enrollments.course_session_id')
                ->orderByDesc('course_sessions.starts_on')->select('enrollments.*'),
            'creator',
        ]);

        $attempts = $trainee->attempts()
            ->with(['examSession.courseSession.course.translations', 'currentPaper', 'recorder'])
            ->get()
            ->sortByDesc(fn (ExamAttempt $a) => $a->examSession->exam_date)
            ->groupBy(fn (ExamAttempt $a) => $a->examSession->course_session_id);

        $enrolledIds = $trainee->enrollments->pluck('course_session_id');

        return view('admin.trainees.show', [
            'trainee' => $trainee,
            'attempts' => $attempts,
            'stats' => [
                'courses' => $trainee->enrollments->count(),
                'passed' => $attempts->flatten()->where('result', ExamResult::Pass)->count(),
                'distinctions' => $attempts->flatten()->where('result', ExamResult::Pass)->where('with_distinction', true)->count(),
            ],
            // Sessions to enrol in: not cancelled, not archived, any date (past sessions too,
            // so a training already held can still be recorded). Upcoming first, then the past, newest first.
            'sessions' => $this->enrollableSessions($enrolledIds),
            'history' => AuditLog::with('user')->where('auditable_type', $trainee->getMorphClass())
                ->where('auditable_id', $trainee->getKey())->latest('id')->limit(10)->get(),
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, CourseSession> */
    private function enrollableSessions($enrolledIds)
    {
        $base = fn () => CourseSession::active()
            ->with('course.translations')
            ->where('status', '!=', SessionStatus::Cancelled)
            ->whereNotIn('id', $enrolledIds);

        return $base()->whereDate('starts_on', '>=', today())->orderBy('starts_on')->limit(80)->get()
            ->concat($base()->whereDate('starts_on', '<', today())->orderByDesc('starts_on')->limit(150)->get());
    }

    public function edit(Trainee $trainee): View
    {
        return view('admin.trainees.edit', ['trainee' => $trainee]);
    }

    public function update(Request $request, Trainee $trainee): RedirectResponse
    {
        $data = $this->validated($request, $trainee);
        $before = $this->auditValues($trainee);
        $trainee->fill($data)->save();
        $after = $this->auditValues($trainee);

        $changed = array_keys(array_filter($after, fn ($v, $k) => ($before[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));
        if ($changed) {
            Audit::record('trainee.updated', $trainee, Arr::only($before, $changed), Arr::only($after, $changed));
        }

        return redirect()->route('admin.trainees.show', $trainee)
            ->with('status', $changed ? __('Changes saved.') : __('Nothing to change.'));
    }

    /** Put the trainee on a session's list (and into its exams). */
    public function enrol(Request $request, Trainee $trainee): RedirectResponse
    {
        $data = $request->validate([
            'course_session_id' => ['required', 'integer', Rule::exists('course_sessions', 'id')->whereNull('deleted_at')],
        ], [], ['course_session_id' => __('session')]);

        $session = CourseSession::with('course.translations')->findOrFail($data['course_session_id']);
        Roster::enrol($session, $trainee, $request->user());

        return redirect()->route('admin.trainees.show', $trainee)
            ->with('status', __('Added to :course, :date.', ['course' => $session->course?->title(), 'date' => $session->dateLabel()]));
    }

    public function destroy(Trainee $trainee): RedirectResponse
    {
        if ($trainee->attempts()->where(fn ($q) => $q->where('result', '!=', ExamResult::Pending->value)->orWhereHas('papers'))->exists()) {
            return back()->withErrors(['action' => __('This trainee has exam results or papers on record, so the record stays.')]);
        }

        Audit::record('trainee.deleted', $trainee, $this->auditValues($trainee));
        $trainee->attempts()->forceDelete();
        $trainee->enrollments()->delete();
        $trainee->delete();

        return redirect()->route('admin.trainees.index')->with('status', __('Trainee deleted.'));
    }

    private function validated(Request $request, ?Trainee $trainee = null): array
    {
        $data = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'id_type' => ['nullable', Rule::enum(IdType::class)],
            'id_number' => ['nullable', 'string', 'max:60',
                Rule::unique('trainees', 'id_number')->where(fn ($q) => $q->where('id_type', $request->input('id_type') ?: IdType::NationalId->value))->ignore($trainee)],
            'date_of_birth' => ['nullable', 'date_format:Y-m-d', 'before:today', 'after:1900-01-01'],
            'nationality' => ['nullable', 'string', 'max:60'],
            'company' => ['nullable', 'string', 'max:255'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+()\s.-]{6,30}$/'],
            'email' => ['nullable', 'email:rfc', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'id_number.unique' => __('A trainee with this ID number is already on record. Search for them instead.'),
            'phone.regex' => __('Enter a phone number with digits only, for example +222 36 00 00 00.'),
        ], [
            'full_name' => __('full name'),
            'id_number' => __('ID number'),
            'date_of_birth' => __('date of birth'),
        ]);

        $data = array_map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v, $data);
        $data['full_name'] = preg_replace('/\s+/u', ' ', $data['full_name']);
        if ($data['id_number'] ?? null) {
            $data['id_number'] = strtoupper(preg_replace('/\s+/', '', $data['id_number']));
            $data['id_type'] ??= IdType::NationalId->value;
        } else {
            $data['id_type'] = null;
        }
        $data['email'] = isset($data['email']) ? strtolower($data['email']) : null;

        return $data;
    }

    private function auditValues(Trainee $trainee): array
    {
        return [
            'full_name' => $trainee->full_name,
            'id' => $trainee->id_number ? ($trainee->id_type?->value.' '.$trainee->id_number) : null,
            'date_of_birth' => $trainee->date_of_birth?->toDateString(),
            'nationality' => $trainee->nationality,
            'company' => $trainee->company,
            'job_title' => $trainee->job_title,
            'phone' => $trainee->phone,
            'email' => $trainee->email,
            'notes' => $trainee->notes ? 'yes' : null,
        ];
    }
}
