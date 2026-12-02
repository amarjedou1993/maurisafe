<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    private function passPasswordStep(User $user): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.challenge'));
        $this->assertGuest();
    }

    public function test_correct_code_completes_sign_in(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->passPasswordStep($user);

        $this->get('/two-factor-challenge')->assertOk()->assertSee('Two-step check');
        $this->post('/two-factor-challenge', ['code' => $this->currentCode($user)])
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $code = $this->currentCode($user);

        $this->passPasswordStep($user);
        $this->post('/two-factor-challenge', ['code' => $code]);
        $this->post('/logout');

        $this->passPasswordStep($user);
        $this->post('/two-factor-challenge', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_wrong_codes_lock_the_account(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->passPasswordStep($user);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/two-factor-challenge', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/two-factor-challenge', ['code' => '000000'])->assertRedirect(route('login'));

        $this->assertTrue($user->fresh()->isLocked());
        $this->assertGuest();
        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
    }

    public function test_recovery_code_works_once(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $codes = $user->replaceRecoveryCodes();

        $this->passPasswordStep($user);
        $this->post('/two-factor-challenge', ['recovery_code' => strtolower($codes[0])])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame(7, $user->fresh()->recoveryCodesLeft());
        $this->assertDatabaseHas('audit_logs', ['action' => 'two_factor.recovery_used', 'user_id' => $user->id]);

        $this->post('/logout');
        $this->passPasswordStep($user);
        $this->post('/two-factor-challenge', ['recovery_code' => $codes[0]])->assertSessionHasErrors('recovery_code');
    }

    public function test_challenge_expires(): void
    {
        $user = User::factory()->withTwoFactor()->create();
        $this->passPasswordStep($user);

        $this->travel(6)->minutes();
        $this->post('/two-factor-challenge', ['code' => $this->currentCode($user)])
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_challenge_page_needs_the_password_step_first(): void
    {
        $this->get('/two-factor-challenge')->assertRedirect(route('login'));
    }

    public function test_setup_flow_turns_two_factor_on_and_shows_recovery_codes_once(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/two-factor/setup')->assertOk()->assertSee('<svg', false);
        $secret = session('two_factor.setup_secret');
        $this->assertIsString($secret);

        $totp = app(Totp::class);
        $this->post('/two-factor/setup', ['code' => $totp->codeAt($secret, $totp->timestep())])
            ->assertRedirect(route('two-factor.recovery-codes'));

        $user->refresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertSame(8, $user->recoveryCodesLeft());
        $this->assertDatabaseHas('audit_logs', ['action' => 'two_factor.enabled', 'user_id' => $user->id]);

        $this->get('/two-factor/recovery-codes')->assertOk()->assertSee('Save your recovery codes');
        // A reload does not show them again.
        $this->get('/two-factor/recovery-codes')->assertRedirect(route('admin.dashboard'));

        // The secret is stored encrypted.
        $raw = \DB::table('users')->where('id', $user->id)->value('two_factor_secret');
        $this->assertNotSame($secret, $raw);
    }

    public function test_setup_rejects_a_wrong_code(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->get('/two-factor/setup');
        $this->post('/two-factor/setup', ['code' => '123456'])->assertSessionHasErrors('code');

        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }

    public function test_setup_page_is_skipped_once_enabled(): void
    {
        $this->actingAsStaff();

        $this->get('/two-factor/setup')->assertRedirect(route('account.security'));
    }
}
