<?php

namespace Database\Seeders;

use App\Enums\ExamResult;
use App\Enums\ReviewVerdict;
use App\Enums\StaffRole;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ExamAttempt;
use App\Models\ReviewComment;
use App\Models\ReviewerAssignment;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Local demo only (phase 5): two reviewers with assigned courses and a few
 * reviews, so the reviewer portal and the admin's "Reviewer comments" inbox
 * have content. Needs DemoTraineeSeeder first (past sessions with results).
 *
 *   php artisan db:seed --class=DemoReviewSeeder
 *
 * Both reviewers sign in with the password "password" and set up two-step
 * sign-in the first time, like any account.
 */
class DemoReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (Demo::seedingRefused()) {
            $this->command?->error('Refusing to seed demo reviewers in production.');

            return;
        }

        $admin = User::where('role', StaffRole::SuperAdmin)->first() ?? User::first();

        $first = User::firstOrCreate(['email' => 'reviewer@maurisafe.test'], [
            'name' => DemoStaffSeeder::ACCOUNTS['reviewer@maurisafe.test'][1],
            'password' => Hash::make('password'),
            'role' => StaffRole::Reviewer,
            'locale' => 'en',
            'is_active' => true,
            'invited_by' => $admin?->id,
        ]);
        $second = User::firstOrCreate(['email' => 'assessor@maurisafe.test'], [
            'name' => 'Khadijetou Mint Salem',
            'password' => Hash::make('password'),
            'role' => StaffRole::Reviewer,
            'locale' => 'ar',
            'is_active' => true,
            'invited_by' => $admin?->id,
        ]);

        $firstAid = Course::where('slug', 'basic-first-aid-cpr-aed')->first();
        $height = Course::where('slug', 'work-at-height')->first();
        $heightSession = CourseSession::where('reference', 'PAST-02')->first();

        // Reviewer 1: the whole first aid course, plus one work at height session.
        // Reviewer 2: the whole work at height course.
        $this->assign($first, $admin, course: $firstAid);
        $this->assign($first, $admin, session: $heightSession);
        $this->assign($second, $admin, course: $height);

        $passed = fn (?Course $course) => $course ? ExamAttempt::where('result', ExamResult::Pass)
            ->whereHas('examSession.courseSession', fn ($s) => $s->where('course_id', $course->id))
            ->whereHas('currentPaper')
            ->with('trainee')
            ->join('trainees', 'trainees.id', '=', 'exam_attempts.trainee_id')
            ->orderBy('trainees.full_name')
            ->select('exam_attempts.*')
            ->get() : collect();

        $aid = $passed($firstAid);
        $wah = $passed($height);

        // [reviewer, attempt, verdict, comment, days ago, read by admin, earlier version]
        $plan = [
            [$first, $aid->get(0), ReviewVerdict::Approved, null, 6, true, null],
            [$first, $aid->get(1), ReviewVerdict::Approved, 'Clear scan, marks add up to the recorded score.', 5, true, null],
            [$first, $aid->get(2), ReviewVerdict::Query, "Question 12 looks changed after marking (two boxes filled, one crossed out).\nPlease check the original paper before the certificate is issued.", 2, false,
                [ReviewVerdict::Approved, null, 4]],
            [$first, $wah->get(0), ReviewVerdict::Approved, null, 1, false, null],
            [$second, $wah->get(1), ReviewVerdict::Approved, 'الورقة واضحة والدرجة مطابقة.', 3, true, null],
            [$second, $wah->get(2), ReviewVerdict::Query, 'The candidate name on the sheet is hard to read. Can you confirm it is the right paper?', 1, false, null],
        ];

        foreach ($plan as [$reviewer, $attempt, $verdict, $body, $ago, $read, $earlier]) {
            if (! $attempt || ReviewComment::where('exam_attempt_id', $attempt->id)->where('reviewer_id', $reviewer->id)->exists()) {
                continue;
            }

            $previous = null;
            if ($earlier) {
                [$v, $b, $daysAgo] = $earlier;
                $previous = $this->review($attempt, $reviewer, $v, $b, 1, null, $daysAgo, true);
            }
            $review = $this->review($attempt, $reviewer, $verdict, $body, $previous ? 2 : 1, $previous, $ago, $read);
            $previous?->update(['is_current' => false]);

            // Audit entries like the real thing, so the history panels have content.
            $this->log('review.paper_opened', $attempt, $reviewer, ['trainee' => $attempt->trainee?->full_name, 'portal' => 'review'], [], $review->created_at->copy()->subMinutes(4));
            $this->log($previous ? 'review.changed' : ($verdict === ReviewVerdict::Query ? 'review.query_raised' : 'review.approved'), $review, $reviewer,
                ['verdict' => $verdict->value, 'version' => $review->version], $previous ? ['verdict' => $previous->verdict->value, 'version' => 1] : [], $review->created_at);
        }
    }

    /** An audit entry dated like the demo review (Audit::record always stamps "now"). */
    private function log(string $action, $subject, User $actor, array $new, array $old, $at): void
    {
        AuditLog::create([
            'user_id' => $actor->id,
            'action' => $action,
            'auditable_type' => $subject->getMorphClass(),
            'auditable_id' => $subject->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'Demo seeder',
            'created_at' => $at,
        ]);
    }

    private function assign(User $reviewer, ?User $by, ?Course $course = null, ?CourseSession $session = null): void
    {
        if (! $course && ! $session) {
            return;
        }

        ReviewerAssignment::firstOrCreate([
            'user_id' => $reviewer->id,
            'course_id' => $course?->id,
            'course_session_id' => $session?->id,
        ], ['assigned_by' => $by?->id]);
    }

    private function review(ExamAttempt $attempt, User $reviewer, ReviewVerdict $verdict, ?string $body, int $version, ?ReviewComment $previous, int $daysAgo, bool $read): ReviewComment
    {
        $at = now()->subDays($daysAgo)->setTime(9 + $version * 2, 12 + $attempt->id % 40);

        $review = new ReviewComment([
            'exam_attempt_id' => $attempt->id,
            'reviewer_id' => $reviewer->id,
            'verdict' => $verdict,
            'body' => $body,
            'version' => $version,
            'supersedes_id' => $previous?->id,
            'is_current' => true,
            'read_by_admin_at' => $read ? $at->copy()->addHours(3) : null,
        ]);
        $review->created_at = $at;
        $review->updated_at = $at;
        $review->save();

        return $review;
    }
}
