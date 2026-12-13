<?php

namespace Tests\Feature;

use App\Enums\SessionStatus;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionsAdminTest extends TestCase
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
            'starts_on' => today()->addDays(10)->toDateString(),
            'ends_on' => today()->addDays(11)->toDateString(),
            'start_time' => '08:30',
            'language' => 'ar',
            'delivery_mode' => 'in_person',
            'location' => 'Maurisafe training centre',
            'city' => 'Nouakchott',
            'pricing' => 'fixed',
            'fee_amount' => '15000',
            'currency' => 'MRU',
            'capacity' => '12',
            'is_public' => '1',
            'reference' => 'wah-2027-01',
        ];
    }

    public function test_a_public_session_appears_on_the_site_with_its_fee(): void
    {
        $admin = $this->actingAsStaff('admin');

        $this->post('/admin/sessions', $this->payload())->assertRedirect();
        $session = CourseSession::firstOrFail();
        $this->assertSame('WAH-2027-01', $session->reference);
        $this->assertSame(SessionStatus::Scheduled, $session->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'session.created', 'auditable_id' => $session->id, 'user_id' => $admin->id]);

        auth()->logout();
        $this->get('/courses/work-at-height')->assertOk()->assertSee($session->dateLabel())->assertSee('15,000');
        $this->get('/courses')->assertSee('Work at Height');
    }

    public function test_price_on_request_and_private_sessions(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload(['pricing' => 'on_request', 'fee_amount' => '999', 'is_public' => '0', 'reference' => '']));
        $session = CourseSession::firstOrFail();
        $this->assertNull($session->fee_amount);
        $this->assertFalse($session->is_public);
        $this->assertNull($session->reference);

        auth()->logout();
        $this->get('/courses/work-at-height')->assertDontSee($session->dateLabel());
    }

    public function test_unknown_language_is_refused_and_dates_are_checked(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload(['language' => 'de']))->assertSessionHasErrors('language');
        $this->post('/admin/sessions', $this->payload(['ends_on' => today()->toDateString()]))->assertSessionHasErrors('ends_on');
        $this->post('/admin/sessions', $this->payload(['pricing' => 'fixed', 'fee_amount' => '']))->assertSessionHasErrors('fee_amount');
        $this->assertSame(0, CourseSession::count());
    }

    public function test_cancelling_removes_it_from_the_site_and_is_logged(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload());
        $session = CourseSession::firstOrFail();

        $this->put(route('admin.sessions.update', $session), $this->payload(['status' => 'cancelled']))->assertRedirect();
        $this->assertSame(SessionStatus::Cancelled, $session->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'session.cancelled', 'auditable_id' => $session->id]);

        auth()->logout();
        $this->get('/courses/work-at-height')->assertDontSee($session->dateLabel());
    }

    public function test_sessions_of_a_draft_course_stay_hidden(): void
    {
        $this->course->update(['status' => 'draft']);
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload());
        $session = CourseSession::firstOrFail();

        $this->get(route('admin.sessions.edit', $session))->assertOk()->assertSee('The course is not published, so its dates stay hidden.');
        auth()->logout();
        $this->get('/courses')->assertDontSee('Work at Height');
    }

    public function test_list_tabs_and_seat_counts(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload());
        $session = CourseSession::firstOrFail();
        Registration::create(['course_id' => $this->course->id, 'course_session_id' => $session->id, 'full_name' => 'A', 'phone' => '1', 'participants' => 3]);
        Registration::create(['course_id' => $this->course->id, 'course_session_id' => $session->id, 'full_name' => 'B', 'phone' => '2', 'participants' => 5, 'status' => 'declined']);

        $this->get('/admin/sessions')->assertOk()->assertSee('Work at Height')->assertSee('of 12 seats', false)->assertSee('<strong>3</strong>', false);
        $this->get('/admin/sessions?when=past')->assertOk()->assertDontSee('WAH-2027-01');
    }

    public function test_a_session_with_requests_cannot_be_deleted(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload());
        $session = CourseSession::firstOrFail();
        Registration::create(['course_session_id' => $session->id, 'full_name' => 'A', 'phone' => '1']);

        $this->delete(route('admin.sessions.destroy', $session))->assertSessionHasErrors('action');
        $this->assertNotSoftDeleted($session);

        Registration::query()->delete();
        $this->delete(route('admin.sessions.destroy', $session))->assertRedirect(route('admin.sessions.index'));
        $this->assertSoftDeleted($session);
        $this->assertDatabaseHas('audit_logs', ['action' => 'session.deleted', 'auditable_id' => $session->id]);
    }

    public function test_schedule_another_like_this_copies_the_details(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/sessions', $this->payload());
        $session = CourseSession::firstOrFail();

        $this->get(route('admin.sessions.create', ['from' => $session->id]))->assertOk()
            ->assertSee('Copied from another session')
            ->assertSee('value="15000"', false)
            ->assertDontSee('WAH-2027-01');
    }
}
