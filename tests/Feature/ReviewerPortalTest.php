<?php

namespace Tests\Feature;

use App\Enums\ExamResult;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ExamAttempt;
use App\Models\ExamPaper;
use App\Models\ExamSession;
use App\Models\ReviewComment;
use App\Models\ReviewerAssignment;
use App\Models\Trainee;
use App\Models\User;
use App\Support\ReviewScope;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ReviewerPortalTest extends TestCase
{
    use RefreshDatabase;

    private Course $firstAid;

    private Course $height;

    private CourseSession $aidSession;

    private CourseSession $heightSession;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('papers');

        $this->firstAid = $this->course('basic-first-aid-cpr-aed', 'Basic First Aid, CPR & AED');
        $this->height = $this->course('work-at-height', 'Work at Height');
        $this->aidSession = $this->courseSession($this->firstAid);
        $this->heightSession = $this->courseSession($this->height);
    }

    private function course(string $slug, string $title): Course
    {
        $course = Course::create(['slug' => $slug, 'status' => 'published']);
        $course->translations()->create(['locale' => 'en', 'title' => $title, 'summary' => 'x']);

        return $course;
    }

    private function courseSession(Course $course): CourseSession
    {
        return CourseSession::create([
            'course_id' => $course->id, 'starts_on' => today()->subDays(5), 'language' => 'en',
            'delivery_mode' => 'in_person', 'currency' => 'MRU', 'status' => 'completed', 'is_public' => true,
        ]);
    }

    /** An attempt with a result and (by default) a scanned PNG paper. */
    private function attempt(CourseSession $session, string $name, ExamResult $result = ExamResult::Pass, bool $paper = true): ExamAttempt
    {
        $exam = ExamSession::firstOrCreate(['course_session_id' => $session->id], [
            'exam_date' => today()->subDays(5), 'max_score' => 15, 'pass_percent' => 60, 'distinction_percent' => 80,
        ]);
        $attempt = ExamAttempt::create([
            'trainee_id' => Trainee::create(['full_name' => $name, 'id_number' => '1120334512'])->id,
            'exam_session_id' => $exam->id, 'result' => $result,
            'score' => $result === ExamResult::Pass ? 12 : 5, 'max_score' => 15,
        ]);

        if ($paper) {
            $png = $this->png();
            Storage::disk('papers')->put('2026/12/'.$attempt->ulid.'.png', $png);
            ExamPaper::create([
                'exam_attempt_id' => $attempt->id, 'disk' => 'papers', 'path' => '2026/12/'.$attempt->ulid.'.png',
                'original_name' => 'scan.png', 'mime_type' => 'image/png', 'size_bytes' => strlen($png), 'page_count' => 1,
                'sha256' => hash('sha256', $png), 'uploaded_by' => $this->uploader()->id,
            ]);
        }

        return $attempt;
    }

    private function uploader(): User
    {
        return User::where('role', 'admin')->first() ?? User::factory()->create(['role' => 'admin']);
    }

    private function png(): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
        }
        $img = imagecreatetruecolor(400, 560);
        imagefill($img, 0, 0, imagecolorallocate($img, 250, 250, 250));
        ob_start();
        imagepng($img);

        return (string) ob_get_clean();
    }

    private function reviewer(array $courses = [], array $sessions = []): User
    {
        $user = $this->actingAsStaff('reviewer');
        foreach ($courses as $c) {
            ReviewerAssignment::create(['user_id' => $user->id, 'course_id' => $c->id]);
        }
        foreach ($sessions as $s) {
            ReviewerAssignment::create(['user_id' => $user->id, 'course_session_id' => $s->id]);
        }

        return $user;
    }

    public function test_a_reviewer_sees_only_passed_trainees_in_assigned_courses(): void
    {
        $passed = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $failed = $this->attempt($this->aidSession, 'Moussa Diallo', ExamResult::Fail);
        $pending = $this->attempt($this->aidSession, 'Oumar Sy', ExamResult::Pending);
        $otherCourse = $this->attempt($this->heightSession, 'Hawa Diop');

        $this->reviewer([$this->firstAid]);

        $this->get('/review/papers?show=all')->assertOk()
            ->assertSee('Aïcha Mint Sidi')
            ->assertDontSee('Moussa Diallo')
            ->assertDontSee('Oumar Sy')
            ->assertDontSee('Hawa Diop');

        $this->get('/review/papers/'.$passed->ulid)->assertOk()->assertSee('Aïcha Mint Sidi');
        foreach ([$failed, $pending, $otherCourse] as $hidden) {
            $this->get('/review/papers/'.$hidden->ulid)->assertNotFound();
        }
        $this->assertTrue(AuditLog::where('action', 'access_denied')->exists());
    }

    public function test_a_single_session_assignment_covers_only_that_session(): void
    {
        $other = $this->courseSession($this->height);
        $inSession = $this->attempt($this->heightSession, 'Hawa Diop');
        $elsewhere = $this->attempt($other, 'Idrissa Sow');

        $user = $this->reviewer(sessions: [$this->heightSession]);

        $this->assertTrue(ReviewScope::allows($user, $inSession));
        $this->assertFalse(ReviewScope::allows($user, $elsewhere));
    }

    public function test_a_reviewer_with_no_assignment_sees_nothing(): void
    {
        $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $this->reviewer();

        $this->get('/review')->assertOk()->assertSee('Nothing is assigned to you yet');
        $this->get('/review/papers?show=all')->assertOk()->assertDontSee('Aïcha Mint Sidi');
    }

    public function test_reviewers_cannot_open_the_back_office_or_admin_paper_links(): void
    {
        $attempt = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $this->reviewer([$this->firstAid]);

        $this->get('/admin')->assertForbidden();
        $this->get('/admin/reviews')->assertForbidden();
        $this->get('/admin/papers/'.$attempt->currentPaper->ulid)->assertForbidden();
        $this->get('/admin/results/'.$attempt->ulid)->assertForbidden();
    }

    public function test_opening_a_paper_is_logged_and_the_scan_needs_a_fresh_signed_link(): void
    {
        $attempt = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $user = $this->reviewer([$this->firstAid]);
        $paper = $attempt->currentPaper;

        $this->get('/review/papers/'.$attempt->ulid)->assertOk()->assertSee('/review/papers/'.$attempt->ulid.'/scan', false);
        $this->get('/review/papers/'.$attempt->ulid)->assertOk();
        $this->assertSame(2, AuditLog::where('action', 'review.paper_opened')->where('user_id', $user->id)->count());

        // No signature: refused.
        $this->get('/review/papers/'.$attempt->ulid.'/scan?u='.$user->id.'&p='.$paper->ulid)->assertForbidden();

        $url = URL::temporarySignedRoute('review.papers.scan', now()->addMinutes(5), ['attempt' => $attempt, 'u' => $user->id, 'p' => $paper->ulid]);
        $response = $this->get($url)->assertOk();
        $this->assertSame('image/png', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', (string) $response->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // A link made for someone else does not work, even when signed.
        $other = User::factory()->withTwoFactor()->create(['role' => 'reviewer']);
        ReviewerAssignment::create(['user_id' => $other->id, 'course_id' => $this->firstAid->id]);
        $this->actingAs($other)->get($url)->assertForbidden();

        // Expired links stop working.
        $this->travel(6)->minutes();
        $this->actingAs($user)->get($url)->assertForbidden();
    }

    public function test_approving_and_changing_a_review_keeps_every_version(): void
    {
        $attempt = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $user = $this->reviewer([$this->firstAid]);

        $this->post('/review/papers/'.$attempt->ulid.'/review', ['verdict' => 'approved'])
            ->assertRedirect('/review/papers/'.$attempt->ulid);
        $first = ReviewComment::sole();
        $this->assertSame(1, $first->version);
        $this->assertTrue(AuditLog::where('action', 'review.approved')->exists());

        // Same again: nothing new.
        $this->post('/review/papers/'.$attempt->ulid.'/review', ['verdict' => 'approved']);
        $this->assertSame(1, ReviewComment::count());

        // A query needs a comment.
        $this->post('/review/papers/'.$attempt->ulid.'/review', ['verdict' => 'query', 'body' => ''])->assertSessionHasErrors('body');

        $this->post('/review/papers/'.$attempt->ulid.'/review', ['verdict' => 'query', 'body' => 'Answer 7 looks changed.'])->assertRedirect();
        $this->assertSame(2, ReviewComment::count());
        $current = ReviewComment::where('is_current', true)->sole();
        $this->assertSame(2, $current->version);
        $this->assertSame($first->id, $current->supersedes_id);
        $this->assertFalse($first->fresh()->is_current);
        $this->assertSame('approved', AuditLog::where('action', 'review.changed')->sole()->old_values['verdict']);

        // Rows are never rewritten or deleted.
        $this->expectException(\LogicException::class);
        $current->update(['body' => 'Rewritten']);
    }

    public function test_save_and_next_opens_the_next_paper_waiting(): void
    {
        $a = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $b = $this->attempt($this->aidSession, 'Brahim Ould Isselmou');
        $this->attempt($this->aidSession, 'Without Scan', paper: false);
        $this->reviewer([$this->firstAid]);

        $this->post('/review/papers/'.$a->ulid.'/review', ['verdict' => 'approved', 'next' => 1])
            ->assertRedirect('/review/papers/'.$b->ulid);
        $this->post('/review/papers/'.$b->ulid.'/review', ['verdict' => 'approved', 'next' => 1])
            ->assertRedirect('/review/papers?show=reviewed');
    }

    public function test_a_paper_without_a_scan_cannot_be_reviewed_yet(): void
    {
        $attempt = $this->attempt($this->aidSession, 'Aïcha Mint Sidi', paper: false);
        $this->reviewer([$this->firstAid]);

        $this->get('/review/papers/'.$attempt->ulid)->assertOk()->assertSee('The scan is not in yet');
        $this->post('/review/papers/'.$attempt->ulid.'/review', ['verdict' => 'approved'])->assertSessionHasErrors('verdict');
        $this->assertSame(0, ReviewComment::count());
    }

    public function test_reviewers_cannot_review_outside_their_scope_and_see_only_their_own_reviews(): void
    {
        $outside = $this->attempt($this->heightSession, 'Hawa Diop');
        $shared = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');

        $colleague = User::factory()->withTwoFactor()->create(['role' => 'reviewer']);
        ReviewComment::create(['exam_attempt_id' => $shared->id, 'reviewer_id' => $colleague->id, 'verdict' => 'query', 'body' => 'Colleague private note']);

        $this->reviewer([$this->firstAid]);
        $this->post('/review/papers/'.$outside->ulid.'/review', ['verdict' => 'approved'])->assertNotFound();
        $this->get('/review/papers/'.$shared->ulid)->assertOk()->assertDontSee('Colleague private note');
        $this->get('/review/reviews')->assertOk()->assertDontSee('Colleague private note');
    }

    public function test_a_super_admin_sees_every_passed_paper_read_only(): void
    {
        $attempt = $this->attempt($this->heightSession, 'Hawa Diop');
        $this->attempt($this->aidSession, 'Moussa Diallo', ExamResult::Fail);
        $this->actingAsStaff('super_admin');

        $this->get('/review/papers?show=all')->assertOk()->assertSee('Hawa Diop')->assertDontSee('Moussa Diallo');
        $this->get('/review/papers/'.$attempt->ulid)->assertOk()->assertSee('Read-only');
        $this->post('/review/papers/'.$attempt->ulid.'/review', ['verdict' => 'approved'])->assertForbidden();
    }

    public function test_admins_cannot_open_the_reviewer_portal(): void
    {
        $this->actingAsStaff('admin');
        $this->get('/review')->assertForbidden();
    }

    public function test_the_admin_inbox_lists_new_reviews_and_opening_the_result_marks_them_read(): void
    {
        $attempt = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $reviewer = User::factory()->withTwoFactor()->create(['role' => 'reviewer', 'name' => 'Khadijetou Mint Salem']);
        $review = ReviewComment::create(['exam_attempt_id' => $attempt->id, 'reviewer_id' => $reviewer->id, 'verdict' => 'query', 'body' => 'Please check answer 12.']);

        $this->actingAsStaff('admin');
        $this->get('/admin/reviews')->assertOk()->assertSee('Please check answer 12.')->assertSee('Khadijetou Mint Salem');
        $this->get('/admin/results/'.$attempt->ulid)->assertOk()->assertSee('Reviewer feedback')->assertSee('Please check answer 12.');
        $this->assertNotNull($review->fresh()->read_by_admin_at);
        $this->get('/admin/reviews')->assertOk()->assertSee('All caught up');
    }

    public function test_a_super_admin_invites_a_reviewer_with_courses_and_manages_access(): void
    {
        $this->actingAsStaff('super_admin');

        $this->post('/admin/staff', [
            'name' => 'Dr Vatma Mint Ely', 'email' => 'vatma@example.mr', 'role' => 'reviewer', 'locale' => 'ar',
            'courses' => [$this->firstAid->id],
        ])->assertRedirect();

        $member = User::where('email', 'vatma@example.mr')->sole();
        $this->assertSame([$this->firstAid->id], $member->reviewerAssignments()->pluck('course_id')->all());

        // Add one session, refuse a duplicate, then remove the course.
        $this->post('/admin/staff/'.$member->id.'/assignments', ['target' => 'session:'.$this->heightSession->id])->assertRedirect();
        $this->post('/admin/staff/'.$member->id.'/assignments', ['target' => 'course:'.$this->firstAid->id]);
        $this->assertSame(2, $member->reviewerAssignments()->count());

        $this->get('/admin/staff/'.$member->id)->assertOk()->assertSee('What they review')->assertSee('Work at Height');

        $course = $member->reviewerAssignments()->whereNotNull('course_id')->sole();
        $this->delete('/admin/staff/'.$member->id.'/assignments/'.$course->id)->assertRedirect();
        $this->assertSame(1, $member->reviewerAssignments()->count());
        $this->assertSame(2, AuditLog::where('action', 'reviewer.assigned')->count());
        $this->assertTrue(AuditLog::where('action', 'reviewer.unassigned')->exists());
    }

    public function test_courses_are_not_given_to_non_reviewers(): void
    {
        $this->actingAsStaff('super_admin');
        $admin = User::factory()->withTwoFactor()->create(['role' => 'admin']);

        $this->post('/admin/staff/'.$admin->id.'/assignments', ['target' => 'course:'.$this->firstAid->id])->assertSessionHasErrors('assignment');
        $this->assertSame(0, ReviewerAssignment::count());
    }

    public function test_reviewer_pages_render_in_arabic(): void
    {
        $attempt = $this->attempt($this->aidSession, 'Aïcha Mint Sidi');
        $this->reviewer([$this->firstAid]);
        $this->withSession(['locale' => 'ar']);

        $this->get('/review')->assertOk()->assertSee('dir="rtl"', false);
        $this->get('/review/papers')->assertOk();
        $this->get('/review/papers/'.$attempt->ulid)->assertOk();
        $this->get('/review/reviews')->assertOk();
    }
}
