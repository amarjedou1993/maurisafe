<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Registration;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_live_numbers_and_the_inbox(): void
    {
        $this->actingAsStaff('super_admin');
        Registration::create(['full_name' => 'Mohamed Lemine', 'phone' => '+222 1', 'company' => 'SNIM', 'participants' => 4, 'status' => 'new']);
        ContactMessage::create(['name' => 'Ahmed Salem', 'subject' => 'Quote for a course', 'message' => 'Hello', 'status' => 'new']);

        $this->get('/admin')->assertOk()
            ->assertSee('New registration requests')
            ->assertSee('Mohamed Lemine')
            ->assertSee('Quote for a course')
            ->assertSee('2 new requests are waiting in the inbox.')
            ->assertSee('Sign-in security')
            ->assertSee('data-palette', false);
    }

    public function test_admins_only_see_their_own_activity(): void
    {
        $boss = User::factory()->superAdmin()->withTwoFactor()->create(['name' => 'Boss Person']);
        Audit::record('staff.updated', null, [], [], $boss);
        $this->actingAsStaff('admin');

        $this->get('/admin')->assertOk()
            ->assertSee('Your recent activity')
            ->assertDontSee('Boss Person')
            ->assertDontSee('Sign-in security');
    }

    public function test_audit_log_shows_readable_labels(): void
    {
        $this->actingAsStaff('super_admin');
        Audit::record('login_failed');

        $this->get('/admin/audit-log')->assertOk()->assertSee('Failed sign-in')->assertSee('Today');
    }

    public function test_status_messages_appear_as_a_toast(): void
    {
        $this->actingAsStaff('super_admin');

        $this->withSession(['status' => 'Saved.'])->get('/admin')->assertOk()
            ->assertSee('ms-toast ms-toast--success', false)->assertSee('Saved.');
    }
}
