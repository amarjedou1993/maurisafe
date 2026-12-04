<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use LogicException;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders(): void
    {
        $this->actingAsStaff();

        $this->get('/account/security')->assertOk()->assertSee('Change password');
    }

    public function test_password_change_needs_the_current_password(): void
    {
        $this->actingAsStaff();

        $this->from('/account/security')->put('/account/password', [
            'current_password' => 'wrong',
            'password' => 'New-Password-2027',
            'password_confirmation' => 'New-Password-2027',
        ])->assertSessionHasErrorsIn('password', 'current_password');
    }

    public function test_password_change_enforces_strength(): void
    {
        $this->actingAsStaff();

        $this->from('/account/security')->put('/account/password', [
            'current_password' => 'password',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrorsIn('password', 'password');
    }

    public function test_password_change_works_and_is_logged(): void
    {
        $user = $this->actingAsStaff();

        $this->from('/account/security')->put('/account/password', [
            'current_password' => 'password',
            'password' => 'New-Password-2027',
            'password_confirmation' => 'New-Password-2027',
        ])->assertRedirect('/account/security')->assertSessionHas('status');

        $this->assertTrue(Hash::check('New-Password-2027', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['action' => 'password.changed', 'user_id' => $user->id]);
    }

    public function test_remembered_devices_are_listed_and_can_be_forgotten(): void
    {
        $user = $this->actingAsStaff();
        $other = User::factory()->create();
        $mine = $user->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'label' => 'Chrome · Windows', 'last_used_at' => now(), 'expires_at' => now()->addDays(30)]);
        $user->trustedDevices()->create(['token_hash' => str_repeat('b', 64), 'label' => 'Safari · iPhone', 'last_used_at' => now(), 'expires_at' => now()->addDays(30)]);
        $theirs = $other->trustedDevices()->create(['token_hash' => str_repeat('c', 64), 'label' => 'Firefox · Linux', 'expires_at' => now()->addDays(30)]);

        $this->get('/account/security')->assertOk()->assertSee('Chrome · Windows')->assertSee('Safari · iPhone')->assertDontSee('Firefox · Linux');

        // Someone else's device cannot be touched.
        $this->delete(route('account.devices.forget', $theirs))->assertNotFound();

        $this->from('/account/security')->delete(route('account.devices.forget', $mine))->assertRedirect('/account/security');
        $this->assertModelMissing($mine);
        $this->assertDatabaseHas('audit_logs', ['action' => 'device.forgotten', 'user_id' => $user->id]);

        $this->from('/account/security')->delete(route('account.devices.forget-all'));
        $this->assertSame(0, $user->trustedDevices()->count());
        $this->assertSame(1, $other->trustedDevices()->count());
    }

    public function test_audit_log_entries_cannot_be_changed_or_deleted(): void
    {
        $user = $this->actingAsStaff();
        $log = Audit::record('test.event', $user, [], ['password' => 'x', 'ok' => 1]);

        $this->assertSame('[redacted]', $log->new_values['password']);

        try {
            $log->update(['action' => 'changed']);
            $this->fail('Update should have been refused.');
        } catch (LogicException) {
        }

        try {
            $log->delete();
            $this->fail('Delete should have been refused.');
        } catch (LogicException) {
        }

        $this->assertSame('test.event', AuditLog::find($log->id)->action);
    }
}
