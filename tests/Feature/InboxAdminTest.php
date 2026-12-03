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

    public function test_several_requests_can_be_marked_at_once_and_undone(): void
    {
        $this->actingAsStaff('admin');
        $a = Registration::create(['full_name' => 'Mohamed Lemine', 'phone' => '1']);
        $b = Registration::create(['full_name' => 'Aicha Ba', 'phone' => '2']);
        $c = Registration::create(['full_name' => 'Oumar Diallo', 'phone' => '3', 'status' => 'enrolled']);

        $this->get(route('admin.registrations.index'))->assertOk()->assertSee('data-bulkbar', false)->assertSee('name="ids[]"', false);

        $this->from(route('admin.registrations.index'))
            ->put(route('admin.registrations.bulk-status'), ['ids' => [$a->id, $b->id, $c->id], 'status' => 'contacted'])
            ->assertRedirect(route('admin.registrations.index'))
            ->assertSessionHas('status', '3 requests marked as “Contacted”.')
            ->assertSessionHas('undo');
        $this->assertSame(RegistrationStatus::Contacted, $a->fresh()->status);
        $this->assertSame(RegistrationStatus::Contacted, $c->fresh()->status);

        $token = session('undo')['token'];
        $this->get(route('admin.registrations.index'))->assertSee('Undo');
        $this->from(route('admin.registrations.index'))->put(route('admin.registrations.bulk-undo'), ['token' => $token])
            ->assertSessionHas('status', 'Change undone.');
        $this->assertSame(RegistrationStatus::New, $a->fresh()->status);
        $this->assertSame(RegistrationStatus::New, $b->fresh()->status);
        $this->assertSame(RegistrationStatus::Enrolled, $c->fresh()->status);

        // An undo works once.
        $this->from(route('admin.registrations.index'))->put(route('admin.registrations.bulk-undo'), ['token' => $token])
            ->assertSessionHas('error');
    }

    public function test_bulk_marking_needs_a_selection_and_staff_access(): void
    {
        $this->actingAsStaff('admin');
        $this->from(route('admin.registrations.index'))->put(route('admin.registrations.bulk-status'), ['status' => 'contacted'])
            ->assertSessionHasErrors('ids');

        $r = Registration::create(['full_name' => 'A', 'phone' => '1']);
        $this->actingAsStaff('reviewer');
        $this->put(route('admin.registrations.bulk-status'), ['ids' => [$r->id], 'status' => 'declined'])->assertForbidden();
        $this->assertSame(RegistrationStatus::New, $r->fresh()->status);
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
