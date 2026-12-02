<?php

namespace Tests\Feature;

use App\Support\Audit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));
        $this->get('/review')->assertRedirect(route('login'));
        $this->get('/account/security')->assertRedirect(route('login'));
    }

    public function test_admin_can_open_the_back_office_but_not_the_review_portal(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin')->assertOk()->assertSee('Dashboard');
        $this->get('/review')->assertForbidden();
        $this->assertDatabaseHas('audit_logs', ['action' => 'access_denied']);
    }

    public function test_reviewer_can_open_the_review_portal_but_not_the_back_office(): void
    {
        $this->actingAsStaff('reviewer');

        $this->get('/review')->assertOk()->assertSee('Nothing to review yet');
        $this->get('/admin')->assertForbidden();
        $this->get('/admin/audit-log')->assertForbidden();
    }

    public function test_super_admin_can_open_everything(): void
    {
        $this->actingAsStaff('super_admin');

        $this->get('/admin')->assertOk();
        $this->get('/review')->assertOk();
        $this->get('/admin/audit-log')->assertOk()->assertSee('Audit log');
    }

    public function test_only_super_admins_see_the_audit_log(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin/audit-log')->assertForbidden();
    }

    public function test_audit_log_can_be_filtered(): void
    {
        $this->actingAsStaff('super_admin');
        Audit::record('paper.viewed');

        $this->get('/admin/audit-log?action=paper.viewed')->assertOk()->assertSee('paper.viewed');
    }

    public function test_disabled_account_is_signed_out_mid_session(): void
    {
        $user = $this->actingAsStaff();
        $user->forceFill(['is_active' => false])->save();

        $this->get('/admin')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_staff_pages_send_security_headers_and_no_store(): void
    {
        $this->actingAsStaff();

        $response = $this->get('/admin');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_home_page_renders(): void
    {
        $this->get('/')->assertOk()->assertSee('Maurisafe');
    }

    public function test_arabic_switches_the_page_to_right_to_left(): void
    {
        $this->get('/lang/ar')->assertRedirect();
        $this->get('/login')->assertOk()->assertSee('dir="rtl"', false)->assertSee('دخول الموظفين');

        $this->get('/lang/en');
        $this->get('/login')->assertSee('dir="ltr"', false);
    }

    public function test_unknown_language_is_refused(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }
}
