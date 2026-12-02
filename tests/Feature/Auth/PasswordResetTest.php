<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_link_is_sent_and_answer_is_the_same_for_unknown_emails(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);

        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status');
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->withTwoFactor()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
            $this->get('/reset-password/'.$notification->token)->assertOk();

            $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'Brand-New-Pass-1',
                'password_confirmation' => 'Brand-New-Pass-1',
            ])->assertRedirect(route('login'));

            return true;
        });

        $this->assertTrue(Hash::check('Brand-New-Pass-1', $user->fresh()->password));

        // Two-factor is still required afterwards.
        $this->post('/login', ['email' => $user->email, 'password' => 'Brand-New-Pass-1'])
            ->assertRedirect(route('two-factor.challenge'));
    }
}
