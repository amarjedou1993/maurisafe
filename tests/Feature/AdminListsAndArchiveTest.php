<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminListsAndArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function course(string $slug, string $title, string $status = 'published'): Course
    {
        $course = Course::create(['slug' => $slug, 'status' => $status]);
        $course->translations()->create(['locale' => 'en', 'title' => $title, 'summary' => 'x']);

        return $course;
    }

    private function makeSession(Course $course, int $days, string $status = 'scheduled'): CourseSession
    {
        return CourseSession::create(['course_id' => $course->id, 'starts_on' => today()->addDays($days)->toDateString(), 'language' => 'ar',
            'delivery_mode' => 'in_person', 'currency' => 'MRU', 'is_public' => true, 'status' => $status]);
    }

    private function request(int $i, array $extra = []): Registration
    {
        return Registration::create($extra + ['request_type' => 'public_seat', 'full_name' => 'Person '.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            'phone' => '+222 '.$i, 'participants' => 1, 'locale' => 'en', 'status' => 'new']);
    }

    public function test_lists_paginate_with_a_choice_of_rows_per_page(): void
    {
        $this->actingAsStaff('admin');
        foreach (range(1, 30) as $i) {
            $this->request($i);
        }

        $this->get('/admin/registrations')->assertOk()
            ->assertSee('Showing <b>1</b> to <b>25</b> of <b>30</b>', false)
            ->assertSee('aria-label="Page 2"', false);
        $this->get('/admin/registrations?per_page=10&page=3')->assertOk()->assertSee('Showing <b>21</b> to <b>30</b> of <b>30</b>', false);
        // Anything but 10, 25, 50 or 100 falls back to 25.
        $this->get('/admin/registrations?per_page=7')->assertOk()->assertSee('Showing <b>1</b> to <b>25</b>', false);
    }

    public function test_columns_sort_both_ways_and_bad_keys_are_ignored(): void
    {
        $this->actingAsStaff('admin');
        $this->request(1, ['full_name' => 'Zeinabou Ba']);
        $this->request(2, ['full_name' => 'Ahmed Fall']);

        $this->get('/admin/registrations?sort=name&dir=asc')->assertOk()->assertSeeInOrder(['Ahmed Fall', 'Zeinabou Ba']);
        $this->get('/admin/registrations?sort=name&dir=desc')->assertOk()->assertSeeInOrder(['Zeinabou Ba', 'Ahmed Fall']);
        $this->get('/admin/registrations?sort=password&dir=sideways')->assertOk();
    }

    public function test_date_filters_and_clear_link(): void
    {
        $this->actingAsStaff('admin');
        $old = ContactMessage::create(['name' => 'Old Message', 'message' => 'x', 'locale' => 'en', 'status' => 'new']);
        $old->forceFill(['created_at' => now()->subDays(40)])->save();
        ContactMessage::create(['name' => 'Fresh Message', 'message' => 'x', 'locale' => 'en', 'status' => 'new']);

        $this->get('/admin/messages?from='.today()->subDays(7)->toDateString())->assertOk()
            ->assertSee('Fresh Message')->assertDontSee('Old Message')->assertSee('Clear filters');
        $this->get('/admin/messages?from=not-a-date')->assertRedirect();
    }

    public function test_archived_courses_leave_the_courses_list_for_the_archive_and_can_come_back(): void
    {
        $this->actingAsStaff('admin');
        $this->course('first-aid', 'First Aid');
        $old = $this->course('old-course', 'Retired Course');

        $this->followingRedirects()->post("/admin/courses/{$old->id}/archive")->assertOk();
        $this->assertNotNull($old->fresh()->archived_at);

        $this->get('/admin/courses')->assertOk()->assertSee('First Aid')->assertDontSee('Retired Course');
        $this->get('/admin/archive')->assertOk()->assertSee('Retired Course')->assertDontSee('First Aid');

        $this->post("/admin/courses/{$old->id}/restore", ['back' => 'archive'])->assertRedirect('/admin/archive?type=courses');
        $this->assertSame('draft', $old->fresh()->status->value);
        $this->assertNull($old->fresh()->archived_at);
    }

    public function test_only_unused_archived_courses_can_be_deleted(): void
    {
        $this->actingAsStaff('admin');
        $live = $this->course('live', 'Live');
        $used = $this->course('used', 'Used', 'archived');
        $unused = $this->course('unused', 'Unused', 'archived');
        $this->makeSession($unused, -30, 'completed');
        $this->request(1, ['course_id' => $used->id]);

        $this->delete("/admin/courses/{$live->id}")->assertSessionHasErrors('action');
        $this->delete("/admin/courses/{$used->id}")->assertSessionHasErrors('action');
        $this->assertNotSoftDeleted($used);

        $this->delete("/admin/courses/{$unused->id}")->assertRedirect('/admin/archive?type=courses');
        $this->assertSoftDeleted($unused);
        $this->assertSame(0, CourseSession::where('course_id', $unused->id)->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'course.deleted', 'auditable_id' => $unused->id]);
    }

    public function test_past_sessions_move_to_the_archive_but_upcoming_ones_cannot(): void
    {
        $this->actingAsStaff('admin');
        $course = $this->course('fa', 'First Aid');
        $past = $this->makeSession($course, -20, 'completed');
        $soon = $this->makeSession($course, 10);

        $this->post("/admin/sessions/{$soon->id}/archive")->assertSessionHasErrors('action');
        $this->assertNull($soon->fresh()->archived_at);

        $this->post("/admin/sessions/{$past->id}/archive")->assertRedirect();
        $this->assertNotNull($past->fresh()->archived_at);
        $this->get('/admin/sessions?when=all')->assertOk()->assertSee('Showing <b>1</b> to <b>1</b> of <b>1</b>', false);
        $this->get('/admin/archive?type=sessions')->assertOk()->assertSee($past->dateLabel());

        $this->post("/admin/sessions/{$past->id}/restore")->assertRedirect('/admin/archive?type=sessions');
        $this->assertNull($past->fresh()->archived_at);
    }

    public function test_archive_all_past_sessions_at_once(): void
    {
        $this->actingAsStaff('admin');
        $course = $this->course('fa', 'First Aid');
        $this->makeSession($course, -40, 'completed');
        $this->makeSession($course, -10);
        $cancelled = $this->makeSession($course, 5, 'cancelled');
        $soon = $this->makeSession($course, 5);

        $this->post('/admin/sessions/archive-past', ['when' => 'past'])->assertRedirect('/admin/sessions?when=past');
        $this->assertSame(2, CourseSession::whereNotNull('archived_at')->count());
        $this->assertNull($cancelled->fresh()->archived_at);
        $this->assertNull($soon->fresh()->archived_at);
    }

    public function test_reviewers_cannot_reach_the_archive(): void
    {
        $this->actingAsStaff('reviewer');
        $this->get('/admin/archive')->assertForbidden();
    }
}
