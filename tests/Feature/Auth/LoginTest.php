<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /** Password, then the emailed code. */
    private function signIn(string $email): TestResponse
    {
        Notification::fake();
        $this->post('/login', ['email' => $email, 'password' => 'password'])->assertRedirect(route('login.code'));

        $code = null;
        Notification::assertSentTo(User::where('email', strtolower($email))->first(), LoginCodeNotification::class, function ($n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return $this->post('/login/code', ['code' => $code]);
    }

    public function test_login_page_renders(): void
    {
        $this->get('/login')->assertOk()->assertSee('Staff sign in');
    }

    public function test_unknown_email_fails_and_is_logged(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed', 'user_id' => null]);
    }

    public function test_wrong_password_counts_a_failed_attempt(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, $user->fresh()->failed_login_attempts);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_failed', 'user_id' => $user->id]);
    }

    public function test_account_locks_after_five_wrong_passwords_and_refuses_the_right_one(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
        }

        $this->assertTrue($user->fresh()->isLocked());
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_locked', 'user_id' => $user->id]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // After the lock period the password works again and the code is emailed.
        $this->travel(16)->minutes();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'));
    }

    public function test_disabled_account_cannot_sign_in(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_email_is_case_insensitive(): void
    {
        $user = User::factory()->create(['email' => 'staff@maurisafe.com']);

        $this->signIn('Staff@Maurisafe.com')->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_reviewer_lands_on_the_review_portal(): void
    {
        $user = User::factory()->reviewer()->create();

        $this->signIn($user->email)->assertRedirect(route('review.dashboard'));
    }

    public function test_successful_login_resets_the_counter_and_records_ip(): void
    {
        $user = User::factory()->create(['failed_login_attempts' => 3]);

        $this->signIn($user->email);

        $user->refresh();
        $this->assertSame(0, $user->failed_login_attempts);
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('127.0.0.1', $user->last_login_ip);
    }

    public function test_logout_is_logged(): void
    {
        $user = $this->actingAsStaff();

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'logout', 'user_id' => $user->id]);
    }

    public function test_login_form_is_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post('/login', ['email' => "x{$i}@example.com", 'password' => 'nope']);
        }

        $this->post('/login', ['email' => 'y@example.com', 'password' => 'nope'])->assertStatus(429);
    }

    public function test_signed_in_staff_are_sent_away_from_the_login_page(): void
    {
        $this->actingAsStaff('reviewer');

        $this->get('/login')->assertRedirect(route('review.dashboard'));
    }

    public function test_audit_entries_never_contain_the_password(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'Secret-Password-123']);

        $this->assertFalse(AuditLog::query()->get()->contains(
            fn ($log) => str_contains(json_encode($log->new_values), 'Secret-Password-123')
        ));
    }
}
