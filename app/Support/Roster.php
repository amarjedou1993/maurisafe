<?php

namespace App\Support;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamResult;
use App\Models\CourseSession;
use App\Models\Enrollment;
use App\Models\ExamAttempt;
use App\Models\ExamSession;
use App\Models\Trainee;
use App\Models\User;

/**
 * Keeps a session's trainee list and its exams in step: everyone enrolled
 * (or who attended) sits each exam of the session, so each has an attempt row
 * ready for a score and a paper.
 */
class Roster
{
    /** Put a trainee on a session's list (once) and into the session's exams. */
    public static function enrol(CourseSession $session, Trainee $trainee, ?User $by = null): Enrollment
    {
        $enrollment = Enrollment::firstOrCreate(
            ['course_session_id' => $session->id, 'trainee_id' => $trainee->id],
            ['status' => EnrollmentStatus::Enrolled, 'created_by' => $by?->getKey()],
        );

        if ($enrollment->wasRecentlyCreated) {
            Audit::record('trainee.enrolled', $trainee, [], ['session' => (string) $session->id, 'course' => $session->course?->translation('en')->title]);
        }

        foreach ($session->examSessions()->get() as $exam) {
            self::ensureAttempt($exam, $trainee);
        }

        return $enrollment;
    }

    /** Give every trainee on the list an attempt for this exam. Returns how many were added. */
    public static function syncExam(ExamSession $exam): int
    {
        $trainees = Trainee::whereIn('id', Enrollment::where('course_session_id', $exam->course_session_id)
            ->whereIn('status', [EnrollmentStatus::Enrolled, EnrollmentStatus::Attended])->select('trainee_id'))
            ->whereDoesntHave('attempts', fn ($q) => $q->where('exam_session_id', $exam->id))
            ->get();

        foreach ($trainees as $trainee) {
            self::ensureAttempt($exam, $trainee);
        }

        return $trainees->count();
    }

    /** Trainees on the list who have no attempt for this exam yet. */
    public static function missingFrom(ExamSession $exam): int
    {
        return Enrollment::where('course_session_id', $exam->course_session_id)
            ->whereIn('status', [EnrollmentStatus::Enrolled, EnrollmentStatus::Attended])
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('exam_attempts')
                ->whereColumn('exam_attempts.trainee_id', 'enrollments.trainee_id')
                ->where('exam_attempts.exam_session_id', $exam->id)
                ->whereNull('exam_attempts.deleted_at'))
            ->count();
    }

    public static function ensureAttempt(ExamSession $exam, Trainee $trainee): ExamAttempt
    {
        $existing = ExamAttempt::where('exam_session_id', $exam->id)->where('trainee_id', $trainee->id)->first();
        if ($existing) {
            return $existing;
        }

        // A resit: earlier attempts at an exam of the same course count before this one.
        $courseId = $exam->courseSession?->course_id;
        $earlier = ExamAttempt::where('trainee_id', $trainee->id)
            ->whereHas('examSession.courseSession', fn ($q) => $q->withTrashed()->where('course_id', $courseId))
            ->whereHas('examSession', fn ($q) => $q->where('exam_date', '<', $exam->exam_date)
                ->orWhere(fn ($w) => $w->where('exam_date', $exam->exam_date)->where('id', '<', $exam->id)))
            ->count();

        return ExamAttempt::create([
            'trainee_id' => $trainee->id,
            'exam_session_id' => $exam->id,
            'attempt_number' => $earlier + 1,
            'result' => ExamResult::Pending,
            'max_score' => $exam->max_score,
        ]);
    }

    /**
     * May this trainee come off the list? Not once a result or a paper is on
     * record for one of the session's exams: mark them "Did not come" instead.
     */
    public static function canRemove(Enrollment $enrollment): bool
    {
        return ! ExamAttempt::where('trainee_id', $enrollment->trainee_id)
            ->whereHas('examSession', fn ($q) => $q->where('course_session_id', $enrollment->course_session_id))
            ->where(fn ($q) => $q->where('result', '!=', ExamResult::Pending->value)->orWhereHas('papers'))
            ->exists();
    }

    /** Take a trainee off the list, with their unmarked attempts. */
    public static function remove(Enrollment $enrollment): void
    {
        ExamAttempt::where('trainee_id', $enrollment->trainee_id)
            ->whereHas('examSession', fn ($q) => $q->where('course_session_id', $enrollment->course_session_id))
            ->where('result', ExamResult::Pending->value)
            ->whereDoesntHave('papers')
            ->forceDelete();

        $enrollment->delete();
    }
}
