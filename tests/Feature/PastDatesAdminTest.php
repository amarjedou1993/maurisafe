<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Trainee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Staff can record training already held: past dates, trainees on them, dates changed freely. */
class PastDatesAdminTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::create(['slug' => 'work-at-height', 'status' => 'published']);
        $this->course->translations()->create(['locale' => 'en', 'title' => 'Work at Height', 'summary' => 'x']);
        $this->course->translations()->create(['locale' => 'ar', 'title' => 'العمل على المرتفعات', 'summary' => 'x']);
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'course_id' => $this->course->id,
            'starts_on' => today()->subMonths(8)->toDateString(),
            'ends_on' => today()->subMonths(8)->addDay()->toDateString(),
            'start_time' => '08:30',
            'language' => 'fr',
            'delivery_mode' => 'in_person',
            'city' => 'Nouakchott',
            'pricing' => 'on_request',
            'currency' => 'MRU',
            'is_public' => '1',
            'status' => 'scheduled',
        ];
    }

    public function test_a_session_can_be_created_in_the_past_and_given_trainees(): void
    {
        $this->actingAsStaff('admin');

        $this->post('/admin/sessions', $this->payload())->assertRedirect()->assertSessionHasNoErrors()
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'Past date'));
        $session = CourseSession::firstOrFail();
        $this->assertTrue($session->starts_on->lt(today()));
        $this->assertFalse($session->isOnPublicSite());

        // Listed under Past, never on the public site.
        $this->get('/admin/sessions?when=past')->assertOk()->assertSee($session->dateLabel());
        auth()->logout();
        $this->get('/courses/work-at-height')->assertOk()->assertDontSee($session->dateLabel());

        $this->actingAsStaff('admin');
        $trainee = Trainee::create(['full_name' => 'Sidi Ahmed']);
        $this->post("/admin/sessions/{$session->id}/trainees", ['trainee' => $trainee->ulid])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('enrollments', ['course_session_id' => $session->id, 'trainee_id' => $trainee->id]);
    }

    public function test_session_dates_can_be_moved_freely(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload(['starts_on' => today()->addDays(5)->toDateString(), 'ends_on' => '']));
        $session = CourseSession::firstOrFail();

        $back = today()->subYear()->toDateString();
        $this->put("/admin/sessions/{$session->id}", $this->payload(['starts_on' => $back, 'ends_on' => today()->subYear()->addDays(2)->toDateString()]))
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame($back, $session->fresh()->starts_on->toDateString());

        $ahead = today()->addMonth()->toDateString();
        $this->put("/admin/sessions/{$session->id}", $this->payload(['starts_on' => $ahead, 'ends_on' => '']))->assertSessionHasNoErrors();
        $this->assertSame($ahead, $session->fresh()->starts_on->toDateString());
    }

    public function test_old_sessions_are_offered_on_the_trainee_and_course_pages(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload());
        $session = CourseSession::firstOrFail();
        $trainee = Trainee::create(['full_name' => 'Mariem Sall']);

        $this->get("/admin/trainees/{$trainee->ulid}")->assertOk()
            ->assertSee('value="'.$session->id.'"', false);
        $this->post("/admin/trainees/{$trainee->ulid}/enrol", ['course_session_id' => $session->id])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('enrollments', ['course_session_id' => $session->id, 'trainee_id' => $trainee->id]);

        $this->get("/admin/courses/{$this->course->id}/edit")->assertOk()
            ->assertSee('Past sessions')->assertSee($session->dateLabel());
    }
}
