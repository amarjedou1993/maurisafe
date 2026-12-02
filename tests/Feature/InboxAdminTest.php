<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Enums\RegistrationStatus;
use App\Models\ContactMessage;
use App\Models\Registration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InboxAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_registrations_list_filters_by_status_and_search(): void
    {
        $this->actingAsStaff('admin');
        Registration::create(['full_name' => 'Mohamed Lemine', 'phone' => '46 02 95 22', 'company' => 'SNIM']);
        Registration::create(['full_name' => 'Aicha Ba', 'phone' => '2', 'status' => 'enrolled']);

        $this->get('/admin/registrations')->assertOk()->assertSee('Mohamed Lemine')->assertSee('Aicha Ba');
        $this->get('/admin/registrations?status=new')->assertSee('Mohamed Lemine')->assertDontSee('Aicha Ba');
        $this->get('/admin/registrations?q=snim')->assertSee('Mohamed Lemine')->assertDontSee('Aicha Ba');
    }

    public function test_a_request_can_be_followed_up_with_status_and_notes(): void
    {
        $admin = $this->actingAsStaff('admin', ['name' => 'Office Admin']);
        $r = Registration::create(['full_name' => 'Mohamed Lemine', 'phone' => '46 02 95 22', 'message' => 'Four people from SNIM.']);

        $this->get(route('admin.registrations.show', $r))->assertOk()
            ->assertSee('Four people from SNIM.')
            ->assertSee('https://wa.me/22246029522', false);

        $this->put(route('admin.registrations.status', $r), ['status' => 'contacted'])->assertRedirect();
        $r->refresh();
        $this->assertSame(RegistrationStatus::Contacted, $r->status);
        $this->assertSame($admin->id, $r->handled_by);
        $this->assertDatabaseHas('audit_logs', ['action' => 'registration.status_changed', 'auditable_id' => $r->id]);

        $this->post(route('admin.registrations.notes', $r), ['body' => 'Called, will confirm Thursday.'])->assertRedirect();
        $this->assertDatabaseHas('staff_notes', ['notable_id' => $r->id, 'body' => 'Called, will confirm Thursday.', 'user_id' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'registration.note_added', 'auditable_id' => $r->id]);

        $this->get(route('admin.registrations.show', $r))->assertSee('Called, will confirm Thursday.')->assertSee('Office Admin');
        $this->post(route('admin.registrations.notes', $r), ['body' => ''])->assertSessionHasErrors('body');
    }

    public function test_opening_a_message_marks_it_read_and_it_can_be_answered(): void
    {
        $this->actingAsStaff('admin');
        $m = ContactMessage::create(['name' => 'Ahmed Salem', 'subject' => 'Quote', 'message' => 'Hello there', 'email' => 'a@example.com']);

        $this->get('/admin/messages')->assertOk()->assertSee('Ahmed Salem');
        $this->get(route('admin.messages.show', $m))->assertOk()->assertSee('Hello there');
        $this->assertSame(MessageStatus::Read, $m->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'message.status_changed', 'auditable_id' => $m->id]);

        $this->put(route('admin.messages.status', $m), ['status' => 'answered']);
        $this->assertSame(MessageStatus::Answered, $m->fresh()->status);

        $this->put(route('admin.messages.status', $m), ['status' => 'new'])->assertRedirect(route('admin.messages.index'));
        $this->assertSame(MessageStatus::New, $m->fresh()->status);

        $this->post(route('admin.messages.notes', $m), ['body' => 'Sent the price list.']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'message.note_added', 'auditable_id' => $m->id]);
    }

    public function test_sidebar_counts_new_items_and_reviewers_are_kept_out(): void
    {
        Registration::create(['full_name' => 'A', 'phone' => '1']);
        ContactMessage::create(['name' => 'B', 'message' => 'x']);
        ContactMessage::create(['name' => 'C', 'message' => 'y']);

        $this->actingAsStaff('admin');
        $this->get('/admin')->assertOk()->assertSee('ms-nav-link__badge', false);

        $this->actingAsStaff('reviewer');
        $this->get('/admin/registrations')->assertForbidden();
        $this->get('/admin/messages')->assertForbidden();
    }

    public function test_audit_log_names_what_was_changed(): void
    {
        $this->actingAsStaff('super_admin');
        $r = Registration::create(['full_name' => 'Mohamed Lemine', 'phone' => '1']);
        $this->put(route('admin.registrations.status', $r), ['status' => 'enrolled']);

        $this->get('/admin/audit-log')->assertOk()->assertSee('Request status changed')->assertSee('Mohamed Lemine');
    }
}
