<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\StaffAccessLink;
use App\Support\StaffAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_super_admins_can_open_staff_accounts(): void
    {
        $this->actingAsStaff('admin');
        $this->get('/admin/staff')->assertForbidden();
        $this->post('/admin/staff', [])->assertForbidden();

        $this->actingAsStaff('super_admin');
        $this->get('/admin/staff')->assertOk()->assertSee('Staff accounts');
        $this->get('/admin/staff/new')->assertOk()->assertSee('Add a staff member');
    }

    public function test_list_can_be_searched_and_filtered(): void
    {
        $this->actingAsStaff('super_admin', ['name' => 'Amar Boss']);
        User::factory()->reviewer()->create(['name' => 'Rita Reviewer']);
        User::factory()->admin()->inactive()->create(['name' => 'Gone Admin']);

        $this->get('/admin/staff?q=rita')->assertSee('Rita Reviewer')->assertDontSee('Gone Admin');
        $this->get('/admin/staff?status=disabled')->assertSee('Gone Admin')->assertDontSee('Rita Reviewer');
        $this->get('/admin/staff?role=reviewer')->assertSee('Rita Reviewer')->assertDontSee('Gone Admin');
    }

    public function test_creating_a_member_sends_an_invitation_and_shows_the_link_once(): void
    {
        Notification::fake();
        $boss = $this->actingAsStaff('super_admin');

        $response = $this->post('/admin/staff', [
            'name' => 'New Person', 'email' => 'New.Person@Example.com', 'role' => 'reviewer', 'locale' => 'ar',
        ]);

        $member = User::where('email', 'new.person@example.com')->firstOrFail();
        $response->assertRedirect(route('admin.staff.show', $member));
        $this->assertSame('reviewer', $member->role->value);
        $this->assertSame($boss->id, $member->invited_by);
        $this->assertSame('pending', $member->staffStatus());

        Notification::assertSentTo($member, StaffAccessLink::class, fn ($n) => $n->kind === 'invite');
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.created', 'auditable_id' => $member->id, 'user_id' => $boss->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.invited', 'auditable_id' => $member->id]);

        $this->followRedirects($response)->assertSee('Invitation sent to new.person@example.com')->assertSee('/welcome/', false);
        $this->get(route('admin.staff.show', $member))->assertDontSee('/welcome/', false);
    }

    public function test_emails_must_be_unique_ignoring_case(): void
    {
        $this->actingAsStaff('super_admin', ['email' => 'boss@maurisafe.test']);

        $this->post('/admin/staff', ['name' => 'X', 'email' => 'BOSS@maurisafe.test', 'role' => 'admin', 'locale' => 'en'])
            ->assertSessionHasErrors('email');
    }

    public function test_invitation_link_lets_the_member_choose_a_password_and_go_straight_in(): void
    {
        Notification::fake();
        $member = User::factory()->reviewer()->create(['email' => 'rev@maurisafe.test', 'last_login_at' => null]);
        $token = Password::broker(StaffAccess::BROKER)->createToken($member);

        $this->get(route('invitation.show', ['token' => $token, 'email' => 'rev@maurisafe.test']))
            ->assertOk()->assertSee('choose your password');

        $this->post('/welcome', [
            'token' => $token, 'email' => 'rev@maurisafe.test',
            'password' => 'Brand-new-Pass1', 'password_confirmation' => 'Brand-new-Pass1',
        ])->assertRedirect(route('review.dashboard'));

        $this->assertAuthenticatedAs($member);
        $this->assertTrue(Hash::check('Brand-new-Pass1', $member->fresh()->password));
        // No app to set up: they are straight in.
        $this->get('/review')->assertOk();

        // The link works once.
        auth()->logout();
        $this->get(route('invitation.show', ['token' => $token, 'email' => 'rev@maurisafe.test']))->assertSee('This link no longer works');
    }

    public function test_reset_link_signs_in_and_forgets_remembered_devices(): void
    {
        $member = User::factory()->create(['email' => 'adm@maurisafe.test', 'last_login_at' => now()]);
        $member->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'label' => 'Chrome · Windows', 'expires_at' => now()->addDays(30)]);
        $token = Password::broker(StaffAccess::BROKER)->createToken($member);

        $this->post('/welcome', [
            'token' => $token, 'email' => 'adm@maurisafe.test',
            'password' => 'Brand-new-Pass1', 'password_confirmation' => 'Brand-new-Pass1',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($member);
        $this->assertSame(0, $member->trustedDevices()->count());
    }

    public function test_bad_invitation_token_is_refused(): void
    {
        User::factory()->create(['email' => 'adm@maurisafe.test']);

        $this->post('/welcome', [
            'token' => 'nope', 'email' => 'adm@maurisafe.test',
            'password' => 'Brand-new-Pass1', 'password_confirmation' => 'Brand-new-Pass1',
        ])->assertSessionHasErrors('password');
        $this->assertGuest();
    }

    public function test_role_can_be_changed_and_is_audited(): void
    {
        $this->actingAsStaff('super_admin');
        $member = User::factory()->reviewer()->create();

        $this->put(route('admin.staff.update', $member), [
            'name' => $member->name, 'email' => $member->email, 'role' => 'admin', 'locale' => 'en',
        ])->assertRedirect(route('admin.staff.show', $member));

        $this->assertSame('admin', $member->fresh()->role->value);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.updated', 'auditable_id' => $member->id]);
    }

    public function test_super_admin_cannot_demote_or_disable_themselves(): void
    {
        $boss = $this->actingAsStaff('super_admin');
        $this->actingAsStaff('super_admin'); // a second super admin exists
        $this->actingAs($boss);

        $this->put(route('admin.staff.update', $boss), [
            'name' => $boss->name, 'email' => $boss->email, 'role' => 'admin', 'locale' => 'en',
        ])->assertSessionHasErrors('role');
        $this->post(route('admin.staff.deactivate', $boss))->assertSessionHasErrors('action');

        $this->assertTrue($boss->fresh()->isSuperAdmin());
        $this->assertTrue($boss->fresh()->is_active);
    }

    public function test_another_super_admin_can_be_demoted_but_the_last_one_is_protected(): void
    {
        $other = User::factory()->superAdmin()->create();
        $boss = $this->actingAsStaff('super_admin');

        $this->assertFalse(StaffAccess::isLastSuperAdmin($other));
        $this->put(route('admin.staff.update', $other), [
            'name' => $other->name, 'email' => $other->email, 'role' => 'admin', 'locale' => 'en',
        ])->assertSessionDoesntHaveErrors();
        $this->assertSame('admin', $other->fresh()->role->value);

        // Now $boss is the only active super admin left.
        $this->assertTrue(StaffAccess::isLastSuperAdmin($boss));
        $this->assertNotNull(StaffAccess::protectionReason($other->fresh(), $boss));
    }

    public function test_deactivate_and_reactivate(): void
    {
        $this->actingAsStaff('super_admin');
        $member = User::factory()->admin()->create();

        $this->post(route('admin.staff.deactivate', $member))->assertSessionHasNoErrors();
        $this->assertFalse($member->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.deactivated', 'auditable_id' => $member->id]);

        $this->post(route('admin.staff.reactivate', $member));
        $this->assertTrue($member->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.reactivated', 'auditable_id' => $member->id]);
    }

    public function test_reset_password_kills_the_old_one_and_sends_a_link(): void
    {
        Notification::fake();
        $this->actingAsStaff('super_admin');
        $member = User::factory()->admin()->create(['last_login_at' => now()]);

        $this->post(route('admin.staff.reset-password', $member))->assertSessionHas('access_link');

        $this->assertFalse(Hash::check('password', $member->fresh()->password));
        Notification::assertSentTo($member, StaffAccessLink::class, fn ($n) => $n->kind === 'reset');
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.password_reset', 'auditable_id' => $member->id]);
    }

    public function test_forget_devices_clears_them(): void
    {
        $this->actingAsStaff('super_admin');
        $member = User::factory()->admin()->create(['last_login_at' => now()]);
        $member->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'label' => 'Safari · iPhone', 'expires_at' => now()->addDays(30)]);

        $this->get(route('admin.staff.show', $member))->assertSee('Forget remembered devices')->assertSee('1 remembered device');
        $this->post(route('admin.staff.forget-devices', $member))->assertSessionHasNoErrors();

        $this->assertSame(0, $member->trustedDevices()->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.devices_forgotten', 'auditable_id' => $member->id]);
    }

    public function test_reset_password_also_forgets_remembered_devices(): void
    {
        $this->actingAsStaff('super_admin');
        $member = User::factory()->admin()->create(['last_login_at' => now()]);
        $member->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'label' => 'Safari · iPhone', 'expires_at' => now()->addDays(30)]);

        $this->post(route('admin.staff.reset-password', $member));

        $this->assertSame(0, $member->trustedDevices()->count());
    }

    public function test_cannot_reset_own_password_or_forget_own_devices_here(): void
    {
        $boss = $this->actingAsStaff('super_admin');

        $this->post(route('admin.staff.reset-password', $boss))->assertSessionHasErrors('action');
        $this->post(route('admin.staff.forget-devices', $boss))->assertSessionHasErrors('action');
    }

    public function test_unlock_clears_a_lockout(): void
    {
        $this->actingAsStaff('super_admin');
        $member = User::factory()->create(['locked_until' => now()->addMinutes(10), 'failed_login_attempts' => 3]);

        $this->get(route('admin.staff.show', $member))->assertSee('Unlock now');
        $this->post(route('admin.staff.unlock', $member));

        $this->assertFalse($member->fresh()->isLocked());
        $this->assertDatabaseHas('audit_logs', ['action' => 'staff.unlocked', 'auditable_id' => $member->id]);
    }

    public function test_staff_pages_render_in_arabic(): void
    {
        $this->actingAsStaff('super_admin');
        $member = User::factory()->reviewer()->create();

        $this->withSession(['locale' => 'ar'])->get('/admin/staff')->assertOk()->assertSee('حسابات الموظفين');
        $this->withSession(['locale' => 'ar'])->get(route('admin.staff.show', $member))->assertOk();
        $this->withSession(['locale' => 'ar'])->get(route('admin.staff.edit', $member))->assertOk();
    }
}
