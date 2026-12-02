<?php

namespace Tests\Feature;

use App\Models\AuditLog;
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

    public function test_recovery_codes_can_be_regenerated(): void
    {
        $user = $this->actingAsStaff();
        $old = $user->replaceRecoveryCodes();

        $this->post('/account/recovery-codes', ['current_password' => 'password'])
            ->assertRedirect(route('two-factor.recovery-codes'));

        $this->assertFalse($user->fresh()->useRecoveryCode($old[0]));
        $this->assertSame(8, $user->fresh()->recoveryCodesLeft());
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
