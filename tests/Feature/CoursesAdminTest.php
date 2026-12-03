<?php

namespace Tests\Feature;

use App\Enums\CourseStatus;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoursesAdminTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_replace_recursive([
            'slug' => '',
            'category' => 'height',
            'accreditation' => 'highfield',
            'duration_days' => '1',
            'sort_order' => '10',
            'is_featured' => '1',
            't' => [
                'en' => [
                    'title' => 'Scaffold Safety',
                    'summary' => 'Work safely on scaffolds.',
                    'overview' => "First paragraph.\n\nSecond paragraph.",
                    'objectives' => "- Inspect a scaffold\n• Use a harness\n\n",
                    'awarding_body' => 'Highfield Qualifications (UK)',
                    'meta_description' => 'Scaffold safety course in Nouakchott.',
                ],
                'ar' => [
                    'title' => 'السلامة على السقالات',
                    'summary' => 'العمل بأمان على السقالات.',
                    'objectives' => "فحص السقالة\nاستخدام الحزام",
                ],
            ],
            'modules' => [
                ['en' => ['title' => 'Hazards', 'description' => 'Falls and objects.'], 'ar' => ['title' => 'المخاطر', 'description' => 'السقوط.']],
                ['en' => ['title' => '', 'description' => ''], 'ar' => ['title' => '', 'description' => '']],
            ],
        ], $overrides);
    }

    public function test_reviewers_cannot_open_the_courses_admin(): void
    {
        $this->actingAsStaff('reviewer');
        $this->get('/admin/courses')->assertForbidden();
        $this->post('/admin/courses', $this->payload())->assertForbidden();
    }

    public function test_admins_and_super_admins_see_the_course_list(): void
    {
        Course::create(['slug' => 'first-aid', 'status' => 'published'])->translations()->create(['locale' => 'en', 'title' => 'First Aid Basics']);

        foreach (['admin', 'super_admin'] as $role) {
            $this->actingAsStaff($role);
            $this->get('/admin/courses')->assertOk()->assertSee('First Aid Basics')->assertSee('No Arabic text yet');
        }
    }

    public function test_a_new_course_is_a_draft_with_both_languages_and_is_not_public(): void
    {
        $admin = $this->actingAsStaff('admin');

        $response = $this->post('/admin/courses', $this->payload());

        $course = Course::where('slug', 'scaffold-safety')->firstOrFail();
        $response->assertRedirect(route('admin.courses.edit', $course));
        $this->assertSame(CourseStatus::Draft, $course->status);
        $this->assertSame('highfield', $course->accreditation->value);

        $en = $course->translation('en');
        $this->assertSame(['Inspect a scaffold', 'Use a harness'], $en->objectives);
        $this->assertSame([['title' => 'Hazards', 'description' => 'Falls and objects.']], $en->modules);
        $this->assertSame('السلامة على السقالات', $course->translation('ar')->title);
        $this->assertSame([['title' => 'المخاطر', 'description' => 'السقوط.']], $course->translation('ar')->modules);

        $this->assertDatabaseHas('audit_logs', ['action' => 'course.created', 'auditable_id' => $course->id, 'user_id' => $admin->id]);

        auth()->logout();
        $this->get('/courses/scaffold-safety')->assertNotFound();
        $this->get('/courses')->assertDontSee('Scaffold Safety');
    }

    public function test_publishing_puts_the_course_on_the_public_site_in_both_languages(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/courses', $this->payload(['intent' => 'publish']));
        $course = Course::where('slug', 'scaffold-safety')->firstOrFail();

        $this->assertSame(CourseStatus::Published, $course->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'course.published', 'auditable_id' => $course->id]);

        auth()->logout();
        $this->get('/courses/scaffold-safety')->assertOk()->assertSee('Scaffold Safety')->assertSee('Inspect a scaffold')->assertSee('Hazards');
        $this->get('/ar/courses/scaffold-safety')->assertOk()->assertSee('السلامة على السقالات');
        $this->get('/courses')->assertSee('Scaffold Safety');
    }

    public function test_a_course_cannot_be_published_without_arabic_title_and_summary(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/courses', $this->payload(['t' => ['ar' => ['title' => '', 'summary' => '', 'objectives' => '']]]));
        $course = Course::where('slug', 'scaffold-safety')->firstOrFail();

        $this->post(route('admin.courses.publish', $course))->assertSessionHasErrors('publish');
        $this->assertSame(CourseStatus::Draft, $course->fresh()->status);
        $this->get(route('admin.courses.edit', $course))->assertOk()->assertSee('Arabic title')->assertSee('Arabic summary');
    }

    public function test_staff_can_preview_a_draft_but_the_public_cannot(): void
    {
        $this->actingAsStaff('admin');
        $this->post('/admin/courses', $this->payload());

        $this->get('/courses/scaffold-safety')->assertOk()->assertSee('Preview: this course is not on the public site')->assertSee('noindex', false);
    }

    public function test_editing_logs_what_changed_and_unpublish_archive_restore_work(): void
    {
        $this->actingAsStaff('super_admin');
        $this->post('/admin/courses', $this->payload(['intent' => 'publish']));
        $course = Course::where('slug', 'scaffold-safety')->firstOrFail();

        $this->put(route('admin.courses.update', $course), $this->payload(['slug' => 'scaffold-safety', 't' => ['en' => ['title' => 'Scaffold Safety Level 1', 'overview' => 'New text.']]]))
            ->assertRedirect(route('admin.courses.edit', $course));
        $log = AuditLog::where('action', 'course.updated')->latest('id')->firstOrFail();
        $this->assertSame('Scaffold Safety', $log->old_values['en.title']);
        $this->assertSame('Scaffold Safety Level 1', $log->new_values['en.title']);
        $this->assertContains('en.overview', $log->new_values['text']);

        $this->post(route('admin.courses.unpublish', $course))->assertRedirect();
        $this->assertSame(CourseStatus::Draft, $course->fresh()->status);
        $this->post(route('admin.courses.archive', $course))->assertRedirect();
        $this->assertSame(CourseStatus::Archived, $course->fresh()->status);
        $this->post(route('admin.courses.restore', $course))->assertRedirect();
        $this->assertSame(CourseStatus::Draft, $course->fresh()->status);

        foreach (['course.unpublished', 'course.archived', 'course.restored'] as $action) {
            $this->assertDatabaseHas('audit_logs', ['action' => $action, 'auditable_id' => $course->id]);
        }
    }

    public function test_slugs_are_unique(): void
    {
        Course::create(['slug' => 'scaffold-safety', 'status' => 'draft'])->translations()->create(['locale' => 'en', 'title' => 'Other']);
        $this->actingAsStaff('admin');

        $this->post('/admin/courses', $this->payload())->assertSessionHasErrors('slug');
    }

    public function test_a_photo_keeps_its_shape_and_is_scaled_down(): void
    {
        Storage::fake('uploads');
        $this->actingAsStaff('admin');

        $this->post('/admin/courses', $this->payload(['image' => UploadedFile::fake()->image('team.jpg', 3000, 1500)]));
        $course = Course::where('slug', 'scaffold-safety')->firstOrFail();

        $this->assertSame(2000, $course->image_width);
        $this->assertSame(1000, $course->image_height);
        Storage::disk('uploads')->assertExists($course->image_path);
        $this->assertStringContainsString('/uploads/courses/', $course->imageUrl());

        // Too small is refused.
        $this->put(route('admin.courses.update', $course), $this->payload(['slug' => 'scaffold-safety', 'image' => UploadedFile::fake()->image('tiny.jpg', 300, 200)]))
            ->assertSessionHasErrors('image');

        // Removing deletes the file.
        $path = $course->image_path;
        $this->put(route('admin.courses.update', $course), $this->payload(['slug' => 'scaffold-safety', 'remove_image' => '1']));
        $this->assertNull($course->fresh()->image_path);
        Storage::disk('uploads')->assertMissing($path);
    }

    public function test_archived_course_hides_its_sessions(): void
    {
        $course = Course::create(['slug' => 'c', 'status' => 'published']);
        $course->translations()->create(['locale' => 'en', 'title' => 'Course C']);
        CourseSession::create(['course_id' => $course->id, 'starts_on' => today()->addDays(5), 'language' => 'ar', 'is_public' => true, 'status' => 'scheduled', 'reference' => 'C-1']);
        Registration::create(['course_id' => $course->id, 'full_name' => 'X', 'phone' => '1']);

        $this->get('/courses')->assertSee('Course C');

        $this->actingAsStaff('admin');
        $this->post(route('admin.courses.archive', $course));
        auth()->logout();

        $this->get('/courses')->assertDontSee('Course C');
        $this->assertSame(1, Registration::where('course_id', $course->id)->count());
    }
}
