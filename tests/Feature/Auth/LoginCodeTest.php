<?php

namespace Tests\Feature\Auth;

use App\Models\AuditLog;
use App\Models\User;
use App\Notifications\LoginCodeNotification;
use App\Support\TrustedDevices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class LoginCodeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    /** Password step; returns the code that was emailed. */
    private function passPasswordStep(User $user): string
    {
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'));
        $this->assertGuest();

        return $this->lastCode($user);
    }

    private function lastCode(User $user): string
    {
        $code = null;
        Notification::assertSentTo($user, LoginCodeNotification::class, function (LoginCodeNotification $n) use (&$code) {
            $code = $n->code;

            return true;
        });

        return $code;
    }

    public function test_password_then_emailed_code_signs_in(): void
    {
        $user = User::factory()->create();
        $code = $this->passPasswordStep($user);

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->get('/login/code')->assertOk()->assertSee('Check your email')->assertSee('Remember this device');

        $this->post('/login/code', ['code' => $code])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->get('/admin')->assertOk();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_code.sent', 'user_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login', 'user_id' => $user->id]);
        $this->assertSame('email_code', AuditLog::where('action', 'login')->latest('id')->first()->new_values['method']);
        // The code is never stored in plain text or in the log.
        $this->assertNotSame($code, \DB::table('users')->where('id', $user->id)->value('login_code_hash'));
        $this->assertStringNotContainsString($code, json_encode(AuditLog::pluck('new_values')));
    }

    public function test_the_email_is_in_the_member_s_language(): void
    {
        $user = User::factory()->create(['locale' => 'ar']);
        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        Notification::assertSentTo($user, LoginCodeNotification::class, function (LoginCodeNotification $n, $channels, $notifiable, $locale) {
            $this->assertSame('ar', $locale);
            $html = (string) $n->toMail($notifiable)->render();
            $this->assertStringContainsString($n->code, $html);

            return true;
        });
    }

    public function test_code_email_renders_in_english(): void
    {
        $user = User::factory()->create(['name' => 'Aicha Ba']);
        $html = (string) (new LoginCodeNotification('482913', 10))->toMail($user)->render();

        $this->assertStringContainsString('482913', $html);
        $this->assertStringContainsString('Hello Aicha', $html);
        $this->assertStringContainsString('expires in 10 minutes', $html);
    }

    public function test_a_code_works_only_once(): void
    {
        $user = User::factory()->create();
        $code = $this->passPasswordStep($user);
        $this->post('/login/code', ['code' => $code]);
        $this->post('/logout');

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);
        $this->post('/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_code_expires_after_ten_minutes(): void
    {
        $user = User::factory()->create();
        $code = $this->passPasswordStep($user);

        $this->travel(11)->minutes();
        $this->post('/login/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_code.failed', 'user_id' => $user->id]);
        // Expired codes do not count towards the lock.
        $this->assertSame(0, $user->fresh()->failed_login_attempts);
    }

    public function test_wrong_codes_lock_the_account(): void
    {
        $user = User::factory()->create();
        $this->passPasswordStep($user);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/login/code', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/login/code', ['code' => '000000'])->assertRedirect(route('login'));

        $this->assertTrue($user->fresh()->isLocked());
        $this->assertNull($user->fresh()->login_code_hash);
        $this->assertGuest();
        $this->get('/login/code')->assertRedirect(route('login'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'account_locked', 'user_id' => $user->id]);
    }

    public function test_resend_waits_a_minute_and_replaces_the_old_code(): void
    {
        $user = User::factory()->create();
        $first = $this->passPasswordStep($user);

        // Too soon: nothing new is sent.
        $this->post('/login/code/resend')->assertRedirect(route('login.code'))->assertSessionHas('code_notice');
        Notification::assertSentToTimes($user, LoginCodeNotification::class, 1);

        $this->travel(61)->seconds();
        $this->post('/login/code/resend')->assertRedirect(route('login.code'))->assertSessionHas('status');
        Notification::assertSentToTimes($user, LoginCodeNotification::class, 2);

        $codes = [];
        Notification::assertSentTo($user, LoginCodeNotification::class, function ($n) use (&$codes) {
            $codes[] = $n->code;

            return true;
        });
        $second = end($codes);

        if ($first !== $second) {
            $this->post('/login/code', ['code' => $first])->assertSessionHasErrors('code');
        }
        $this->post('/login/code', ['code' => $second])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_number_of_codes_is_limited(): void
    {
        $user = User::factory()->create();
        $this->passPasswordStep($user);

        for ($i = 0; $i < 6; $i++) {
            $this->travel(61)->seconds();
            $this->post('/login/code/resend');
        }

        Notification::assertSentToTimes($user, LoginCodeNotification::class, 5);
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_code.limited', 'user_id' => $user->id]);
    }

    public function test_challenge_expires(): void
    {
        $user = User::factory()->create();
        $code = $this->passPasswordStep($user);

        $this->travel(16)->minutes();
        $this->post('/login/code', ['code' => $code])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_code_page_needs_the_password_step_first(): void
    {
        $this->get('/login/code')->assertRedirect(route('login'));
        $this->post('/login/code/resend')->assertRedirect(route('login'));
    }

    public function test_remembered_device_skips_the_code_for_30_days(): void
    {
        $user = User::factory()->create();
        $code = $this->passPasswordStep($user);

        $response = $this->post('/login/code', ['code' => $code, 'remember' => '1']);
        $response->assertRedirect(route('admin.dashboard'))->assertCookie(TrustedDevices::COOKIE);
        $this->assertDatabaseHas('audit_logs', ['action' => 'device.remembered', 'user_id' => $user->id]);
        $this->assertSame(1, $user->trustedDevices()->count());

        $cookie = $response->getCookie(TrustedDevices::COOKIE, false)->getValue();
        $this->post('/logout');

        // Same browser: no code.
        $this->withUnencryptedCookie(TrustedDevices::COOKIE, $cookie)
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($user);
        $this->assertSame('trusted_device', AuditLog::where('action', 'login')->latest('id')->first()->new_values['method']);
        Notification::assertSentToTimes($user, LoginCodeNotification::class, 1);
        $this->post('/logout');

        // Still needs the password.
        $this->withUnencryptedCookie(TrustedDevices::COOKIE, $cookie)
            ->post('/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        // After 30 days the code is asked for again.
        $this->travel(31)->days();
        $this->withUnencryptedCookie(TrustedDevices::COOKIE, $cookie)
            ->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'));
        $this->assertGuest();
    }

    public function test_a_device_remembered_for_someone_else_does_not_help(): void
    {
        $alice = User::factory()->create();
        $bob = User::factory()->create();
        $code = $this->passPasswordStep($alice);
        $cookie = $this->post('/login/code', ['code' => $code, 'remember' => '1'])->getCookie(TrustedDevices::COOKIE, false)->getValue();
        $this->post('/logout');

        $this->withUnencryptedCookie(TrustedDevices::COOKIE, $cookie)
            ->post('/login', ['email' => $bob->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'));
        $this->assertGuest();
    }

    public function test_not_ticking_remember_keeps_asking(): void
    {
        $user = User::factory()->create();
        $code = $this->passPasswordStep($user);

        $this->post('/login/code', ['code' => $code])->assertCookieMissing(TrustedDevices::COOKIE);
        $this->assertSame(0, $user->trustedDevices()->count());
    }

    public function test_a_failed_email_is_shown_and_logged(): void
    {
        $user = User::factory()->create();
        Notification::shouldReceive('send')->andThrow(new \RuntimeException('SMTP down'));

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('login.code'))
            ->assertSessionHas('code_notice');
        $this->assertDatabaseHas('audit_logs', ['action' => 'login_code.send_failed', 'user_id' => $user->id]);
    }
}
