<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamResult;
use App\Enums\RegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\Registration;
use App\Models\Trainee;
use App\Support\Audit;
use App\Support\Roster;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * A session's trainee list: who is on it, who came, and quick ways to fill
 * it (an existing trainee, a new one, or a seat request marked Enrolled).
 */
class RosterController extends Controller
{
    public function show(Request $request, CourseSession $session): View
    {
        $session->load(['course.translations', 'examSessions']);
        $term = trim((string) $request->query('find', ''));

        $enrollments = $session->enrollments()
            ->with(['trainee'])
            ->join('trainees', 'trainees.id', '=', 'enrollments.trainee_id')
            ->orderBy('trainees.full_name')
            ->select('enrollments.*')
            ->get();

        // Results of this session's exams, per trainee.
        $attempts = ExamAttempt::whereIn('exam_session_id', $session->examSessions->pluck('id'))
            ->with('currentPaper')->get()->groupBy('trainee_id');

        $onList = $enrollments->pluck('trainee_id');

        return view('admin.sessions.trainees', [
            'session' => $session,
            'enrollments' => $enrollments,
            'attempts' => $attempts,
            'term' => $term,
            'matches' => mb_strlen($term) >= 2
                ? Trainee::search($term)->whereNotIn('id', $onList)->orderBy('full_name')->limit(8)->get()
                : collect(),
            // Seat requests for this session that are not declined and whose person is not on the list yet.
            'requests' => $session->registrations()
                ->whereIn('status', [RegistrationStatus::Enrolled, RegistrationStatus::Contacted, RegistrationStatus::New])
                ->orderByRaw("case status when 'enrolled' then 0 when 'contacted' then 1 else 2 end")
                ->latest('id')->limit(20)->get()
                ->reject(fn (Registration $r) => $this->traineeFor($r)?->enrollments->contains('course_session_id', $session->id)),
        ]);
    }

    /** Add an existing trainee to the list. */
    public function store(Request $request, CourseSession $session): RedirectResponse
    {
        $data = $request->validate(['trainee' => ['required', 'string', Rule::exists('trainees', 'ulid')->whereNull('deleted_at')]]);
        $trainee = Trainee::where('ulid', $data['trainee'])->firstOrFail();
        Roster::enrol($session, $trainee, $request->user());

        return redirect()->route('admin.sessions.trainees', $session)
            ->with('status', __(':name added to the list.', ['name' => $trainee->full_name]));
    }

    /** Turn a seat request into a trainee on the list, and mark the request Enrolled. */
    public function fromRequest(Request $request, CourseSession $session, Registration $registration): RedirectResponse
    {
        abort_unless($registration->course_session_id === $session->id, 404);

        $trainee = $this->traineeFor($registration);
        if (! $trainee) {
            $trainee = Trainee::create([
                'full_name' => $registration->full_name,
                'company' => $registration->company,
                'phone' => $registration->phone,
                'email' => $registration->email ? strtolower($registration->email) : null,
                'created_by' => $request->user()->getKey(),
            ]);
            Audit::record('trainee.created', $trainee, [], ['full_name' => $trainee->full_name, 'from_request' => (string) $registration->id]);
        }

        Roster::enrol($session, $trainee, $request->user());

        if ($registration->status !== RegistrationStatus::Enrolled) {
            $old = $registration->status;
            $registration->forceFill(['status' => RegistrationStatus::Enrolled, 'handled_by' => $request->user()->getKey(), 'handled_at' => now()])->save();
            Audit::record('registration.status_changed', $registration, ['status' => $old?->value], ['status' => RegistrationStatus::Enrolled->value]);
        }

        return redirect()->route('admin.sessions.trainees', $session)
            ->with('status', __(':name added to the list.', ['name' => $trainee->full_name]));
    }

    /** Mark attendance: enrolled, attended, did not come, cancelled. */
    public function update(Request $request, Enrollment $enrollment): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(EnrollmentStatus::class)]]);
        $new = EnrollmentStatus::from($data['status']);
        $old = $enrollment->status;

        if ($new !== $old) {
            $enrollment->update(['status' => $new]);
            Audit::record('enrollment.status_changed', $enrollment->trainee, ['attendance' => $old->value], ['attendance' => $new->value, 'session' => (string) $enrollment->course_session_id]);

            $session = $enrollment->session;
            if ($new->sitsExams()) {
                foreach ($session->examSessions()->get() as $exam) {
                    Roster::ensureAttempt($exam, $enrollment->trainee);
                }
            } elseif ($new === EnrollmentStatus::NoShow) {
                // Did not come: their unmarked exams become "Absent".
                ExamAttempt::where('trainee_id', $enrollment->trainee_id)
                    ->whereIn('exam_session_id', $session->examSessions()->pluck('id'))
                    ->where('result', ExamResult::Pending)
                    ->update(['result' => ExamResult::Absent, 'result_recorded_by' => $request->user()->getKey(), 'result_recorded_at' => now()]);
            }
        }

        return redirect(route('admin.sessions.trainees', $enrollment->course_session_id).'#t-'.$enrollment->trainee->ulid)
            ->with('status', __(':name: :status.', ['name' => $enrollment->trainee->full_name, 'status' => $new->label()]));
    }

    public function destroy(Enrollment $enrollment): RedirectResponse
    {
        $sessionId = $enrollment->course_session_id;
        if (! Roster::canRemove($enrollment)) {
            return back()->withErrors(['action' => __('This trainee already has a result or a paper for this session, so they stay on the list. Mark them “Did not come” instead.')]);
        }

        Audit::record('trainee.unenrolled', $enrollment->trainee, ['session' => (string) $sessionId]);
        Roster::remove($enrollment);

        return redirect()->route('admin.sessions.trainees', $sessionId)
            ->with('status', __(':name taken off the list.', ['name' => $enrollment->trainee->full_name]));
    }

    /** The trainee a request most likely refers to: same phone or same email. */
    private function traineeFor(Registration $registration): ?Trainee
    {
        $digits = $registration->phoneDigits();

        return Trainee::with('enrollments')
            ->where(function ($q) use ($registration, $digits) {
                $q->when($registration->email, fn ($w, $email) => $w->orWhere('email', strtolower($email)));
                if (strlen($digits) >= 6) {
                    $q->orWhere('phone', $registration->phone);
                }
            })
            ->when(! $registration->email && strlen($digits) < 6, fn ($q) => $q->whereRaw('0 = 1'))
            ->first();
    }
}
