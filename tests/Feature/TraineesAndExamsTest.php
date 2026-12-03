<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamResult;
use App\Enums\RegistrationStatus;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ExamAttempt;
use App\Models\ExamPaper;
use App\Models\ExamSession;
use App\Models\Registration;
use App\Models\Trainee;
use App\Support\Roster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TraineesAndExamsTest extends TestCase
{
    use RefreshDatabase;

    private CourseSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('papers');

        $course = Course::create(['slug' => 'basic-first-aid-cpr-aed', 'status' => 'published']);
        $course->translations()->create(['locale' => 'en', 'title' => 'Basic First Aid, CPR & AED', 'summary' => 'x']);
        $course->translations()->create(['locale' => 'ar', 'title' => 'الإسعافات الأولية', 'summary' => 'x']);

        $this->session = CourseSession::create([
            'course_id' => $course->id, 'starts_on' => today()->subDays(3), 'language' => 'ar',
            'delivery_mode' => 'in_person', 'currency' => 'MRU', 'status' => 'completed', 'is_public' => true,
        ]);
    }

    private function trainee(string $name = 'Aïcha Mint Sidi', array $extra = []): Trainee
    {
        return Trainee::create(['full_name' => $name] + $extra);
    }

    private function exam(array $extra = []): ExamSession
    {
        return ExamSession::create($extra + [
            'course_session_id' => $this->session->id, 'exam_date' => today()->subDays(3),
            'max_score' => 15, 'pass_percent' => 60, 'distinction_percent' => 80,
        ]);
    }

    public function test_marking_thresholds_follow_the_highfield_rules(): void
    {
        $exam = $this->exam();
        $this->assertSame(9.0, $exam->passScore());
        $this->assertSame(12.0, $exam->distinctionScore());
        $this->assertSame([ExamResult::Fail, false], $exam->grade(8.5));
        $this->assertSame([ExamResult::Pass, false], $exam->grade(9));
        $this->assertSame([ExamResult::Pass, true], $exam->grade(12));

        // 70% of 20 is 14; no distinction grade at all.
        $other = $this->exam(['max_score' => 20, 'pass_percent' => 70, 'distinction_percent' => null]);
        $this->assertSame(14.0, $other->passScore());
        $this->assertSame([ExamResult::Pass, false], $other->grade(20));
    }

    public function test_admin_adds_a_trainee_and_the_same_id_cannot_be_added_twice(): void
    {
        $admin = $this->actingAsStaff('admin');

        $this->post('/admin/trainees', [
            'full_name' => '  Mohamed   Lemine Ould Ahmed ', 'id_type' => 'national_id', 'id_number' => '1120 334 500',
            'company' => 'Atlantic Drilling', 'phone' => '+222 22 10 40 11', 'email' => 'ML@Example.mr',
        ])->assertRedirect();

        $trainee = Trainee::firstOrFail();
        $this->assertSame('Mohamed Lemine Ould Ahmed', $trainee->full_name);
        $this->assertSame('1120334500', $trainee->id_number);
        $this->assertSame('ml@example.mr', $trainee->email);
        $this->assertSame(26, strlen($trainee->ulid));
        $this->assertDatabaseHas('audit_logs', ['action' => 'trainee.created', 'user_id' => $admin->id]);

        $this->get('/admin/trainees/'.$trainee->ulid)->assertOk()->assertSee('Mohamed Lemine Ould Ahmed');
        $this->get('/admin/trainees/'.$trainee->id)->assertNotFound(); // never by number

        $this->post('/admin/trainees', ['full_name' => 'Someone Else', 'id_type' => 'national_id', 'id_number' => '1120334500'])
            ->assertSessionHasErrors('id_number');
    }

    public function test_reviewers_cannot_reach_trainees_exams_or_papers(): void
    {
        $attempt = Roster::ensureAttempt($this->exam(), $this->trainee());
        $paper = ExamPaper::create([
            'exam_attempt_id' => $attempt->id, 'disk' => 'papers', 'path' => 'x.pdf', 'original_name' => 'x.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 10, 'sha256' => str_repeat('a', 64),
            'uploaded_by' => $this->actingAsStaff('admin')->id,
        ]);

        $this->actingAsStaff('reviewer');
        $this->get('/admin/trainees')->assertForbidden();
        $this->get('/admin/exams')->assertForbidden();
        $this->get('/admin/papers/'.$paper->ulid)->assertForbidden();
    }

    public function test_seat_request_becomes_a_trainee_on_the_list_and_joins_the_exam(): void
    {
        $this->actingAsStaff('admin');
        $exam = $this->exam();
        $request = Registration::create([
            'request_type' => 'public_seat', 'course_id' => $this->session->course_id, 'course_session_id' => $this->session->id,
            'full_name' => 'Oumar Sy', 'phone' => '+222 36 00 00 01', 'participants' => 1, 'status' => 'contacted', 'locale' => 'en',
        ]);

        $this->get('/admin/sessions/'.$this->session->id.'/trainees')->assertOk()->assertSee('Oumar Sy');
        $this->post('/admin/sessions/'.$this->session->id.'/trainees/from-request/'.$request->id)->assertRedirect();

        $trainee = Trainee::where('full_name', 'Oumar Sy')->firstOrFail();
        $this->assertSame(RegistrationStatus::Enrolled, $request->fresh()->status);
        $this->assertTrue($trainee->enrollments()->where('course_session_id', $this->session->id)->exists());
        $this->assertSame(1, $exam->attempts()->where('trainee_id', $trainee->id)->count());

        // Same request again: no duplicate trainee.
        $this->post('/admin/sessions/'.$this->session->id.'/trainees/from-request/'.$request->id);
        $this->assertSame(1, Trainee::where('full_name', 'Oumar Sy')->count());
    }

    public function test_setting_up_an_exam_puts_everyone_on_the_list_on_the_sheet(): void
    {
        $this->actingAsStaff('admin');
        $a = $this->trainee('A');
        $b = $this->trainee('B');
        $c = $this->trainee('C');
        Roster::enrol($this->session, $a);
        Roster::enrol($this->session, $b);
        Roster::enrol($this->session, $c)->update(['status' => EnrollmentStatus::Cancelled]);

        $this->get('/admin/exams/new?session='.$this->session->id)->assertOk()->assertSee('value="15"', false);
        $this->post('/admin/exams', [
            'course_session_id' => $this->session->id, 'exam_date' => today()->toDateString(),
            'max_score' => 15, 'pass_percent' => 60, 'has_distinction' => '1', 'distinction_percent' => 80,
        ])->assertRedirect();

        $exam = ExamSession::firstOrFail();
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $exam->attempts()->pluck('trainee_id')->all());
        $this->get('/admin/exams/'.$exam->id)->assertOk()->assertSee('Results sheet');

        // Someone joins the list later.
        $d = $this->trainee('D');
        Roster::enrol($this->session, $d);
        $this->assertSame(3, $exam->attempts()->count());
    }

    public function test_the_sheet_grades_scores_and_logs_every_change(): void
    {
        $admin = $this->actingAsStaff('admin');
        $exam = $this->exam();
        [$a, $b, $c, $d] = collect(['A', 'B', 'C', 'D'])->map(fn ($n) => Roster::ensureAttempt($exam, $this->trainee($n)))->all();

        $this->put('/admin/exams/'.$exam->id.'/results', ['results' => [
            $a->ulid => ['score' => '9', 'absent' => '0'],
            $b->ulid => ['score' => '8.5', 'absent' => '0'],
            $c->ulid => ['score' => '13', 'absent' => '0'],
            $d->ulid => ['score' => '', 'absent' => '1'],
        ]])->assertRedirect()->assertSessionHas('status', '4 results saved.');

        $this->assertSame(ExamResult::Pass, $a->fresh()->result);
        $this->assertSame(ExamResult::Fail, $b->fresh()->result);
        $this->assertTrue($c->fresh()->with_distinction);
        $this->assertSame(ExamResult::Absent, $d->fresh()->result);
        $this->assertSame($admin->id, $a->fresh()->result_recorded_by);
        $this->assertSame(4, AuditLog::where('action', 'result.recorded')->count());

        // A correction is a change, with the old value kept.
        $this->put('/admin/exams/'.$exam->id.'/results', ['results' => [$b->ulid => ['score' => '10']]]);
        $this->assertSame(ExamResult::Pass, $b->fresh()->result);
        $log = AuditLog::where('action', 'result.changed')->firstOrFail();
        $this->assertSame('fail', $log->old_values['result']);

        // Out of range and quarter marks are refused.
        $this->put('/admin/exams/'.$exam->id.'/results', ['results' => [$a->ulid => ['score' => '16']]])
            ->assertSessionHasErrors('results.'.$a->ulid.'.score');
        $this->put('/admin/exams/'.$exam->id.'/results', ['results' => [$a->ulid => ['score' => '9.25']]])
            ->assertSessionHasErrors('results.'.$a->ulid.'.score');
    }

    public function test_changing_the_marking_rules_grades_again(): void
    {
        $this->actingAsStaff('admin');
        $exam = $this->exam();
        $attempt = Roster::ensureAttempt($exam, $this->trainee());
        $this->put('/admin/exams/'.$exam->id.'/results', ['results' => [$attempt->ulid => ['score' => '10']]]);
        $this->assertSame(ExamResult::Pass, $attempt->fresh()->result);

        $this->put('/admin/exams/'.$exam->id, [
            'exam_date' => today()->toDateString(), 'max_score' => 15, 'pass_percent' => 70, 'has_distinction' => '0',
        ])->assertRedirect();

        $this->assertSame(ExamResult::Fail, $attempt->fresh()->result); // 70% of 15 is 10.5
        $this->assertNull($exam->fresh()->distinction_percent);
    }

    public function test_paper_upload_is_private_replace_keeps_history_and_views_are_logged(): void
    {
        $admin = $this->actingAsStaff('admin');
        $attempt = Roster::ensureAttempt($this->exam(), $this->trainee('Fatimetou Mint Abdallahi'));
        $pdf = UploadedFile::fake()->createWithContent('Fatimetou scan.pdf', "%PDF-1.4\n1 0 obj << /Type /Page >> endobj\n2 0 obj << /Type /Page >> endobj\n%%EOF");

        $this->post('/admin/results/'.$attempt->ulid.'/paper', ['paper' => $pdf])->assertRedirect();
        $first = ExamPaper::firstOrFail();
        $this->assertSame('application/pdf', $first->mime_type);
        $this->assertSame(2, $first->page_count);
        $this->assertStringNotContainsString('Fatimetou', $first->path);
        Storage::disk('papers')->assertExists($first->path);
        $this->assertDatabaseHas('audit_logs', ['action' => 'paper.uploaded', 'auditable_id' => $first->id]);

        // A new scan replaces it; the old file stays.
        $png = UploadedFile::fake()->image('scan.png', 400, 600);
        $this->post('/admin/results/'.$attempt->ulid.'/paper', ['paper' => $png, 'back' => 'sheet'])->assertRedirect();
        $this->assertNotNull($first->fresh()->replaced_at);
        $this->assertSame($first->id, ExamPaper::whereNotNull('replaced_at')->value('id'));
        $current = $attempt->currentPaper()->firstOrFail();
        $this->assertSame('image/png', $current->mime_type);
        Storage::disk('papers')->assertExists($first->path);

        // Viewing streams it inline, with no personal data in the file name, and logs it.
        $response = $this->get('/admin/papers/'.$current->ulid)->assertOk();
        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));
        $this->assertStringNotContainsString('Fatimetou', $response->headers->get('Content-Disposition'));
        $this->assertSame('SAMEORIGIN', $response->headers->get('X-Frame-Options'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'paper.viewed', 'auditable_id' => $current->id, 'user_id' => $admin->id]);
        $this->get('/admin/papers/'.$current->ulid.'?download=1')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'paper.downloaded', 'auditable_id' => $current->id]);

        // Anything but PDF, JPG or PNG is refused.
        $this->post('/admin/results/'.$attempt->ulid.'/paper', ['paper' => UploadedFile::fake()->createWithContent('a.pdf', 'just text')])
            ->assertSessionHasErrors('paper');
    }

    public function test_records_with_results_are_kept(): void
    {
        $this->actingAsStaff('admin');
        $exam = $this->exam();
        $trainee = $this->trainee();
        $enrollment = Roster::enrol($this->session, $trainee);
        $attempt = $exam->attempts()->firstOrFail();

        // Before any result: can come off the list (its empty attempt goes too).
        $this->assertTrue(Roster::canRemove($enrollment));

        $this->put('/admin/results/'.$attempt->ulid, ['outcome' => 'score', 'score' => '11', 'certificate_number' => 'hq-1'])->assertRedirect();
        $this->assertSame('HQ-1', $attempt->fresh()->certificate_number);

        $this->delete('/admin/enrollments/'.$enrollment->id)->assertSessionHasErrors('action');
        $this->delete('/admin/trainees/'.$trainee->ulid)->assertSessionHasErrors('action');
        $this->delete('/admin/exams/'.$exam->id)->assertSessionHasErrors('action');
        $this->assertNotNull($trainee->fresh());

        // Did not come: unmarked exams become Absent.
        $other = $this->trainee('Other');
        $e2 = Roster::enrol($this->session, $other);
        $this->put('/admin/enrollments/'.$e2->id, ['status' => 'no_show'])->assertRedirect();
        $this->assertSame(ExamResult::Absent, ExamAttempt::where('trainee_id', $other->id)->first()->result);
    }

    public function test_pages_open_in_english_and_arabic(): void
    {
        $this->actingAsStaff('admin');
        $exam = $this->exam();
        $trainee = $this->trainee();
        Roster::enrol($this->session, $trainee);
        $attempt = $exam->attempts()->firstOrFail();

        foreach (['en', 'ar'] as $locale) {
            $this->get('/lang/'.$locale);
            foreach (['/admin/trainees', '/admin/trainees/new', '/admin/trainees/'.$trainee->ulid, '/admin/trainees/'.$trainee->ulid.'/edit',
                '/admin/exams', '/admin/exams/'.$exam->id, '/admin/exams/'.$exam->id.'/edit', '/admin/results/'.$attempt->ulid,
                '/admin/sessions/'.$this->session->id.'/trainees', '/admin/sessions/'.$this->session->id.'/trainees?find=A'] as $url) {
                $this->get($url)->assertOk();
            }
        }
        $this->get('/admin/trainees')->assertSee('المتدربون');
    }
}
