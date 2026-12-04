<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Instant page changes: Turbo swaps pages in place and fetches a page while the pointer
 * rests on its link. Pages that act just by being opened are never fetched early.
 */
class InstantPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_load_turbo_and_tell_it_which_pages_never_to_fetch_early(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('assets/js/vendor/turbo.min.js', false)
            ->assertSee('assets/js/instant.js', false)
            ->assertSee('<meta name="ms-no-preload"', false)
            ->assertSee('/lang/*', false)
            ->assertSee('<meta name="view-transition" content="same-origin">', false)
            ->assertDontSee('speculationrules', false);
    }

    public function test_the_policy_allows_only_turbos_loading_bar_style_by_nonce(): void
    {
        $response = $this->get('/');
        $csp = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/style-src 'self' 'nonce-([A-Za-z0-9+\\/=]+)'/", $csp);
        preg_match("/'nonce-([^']+)'/", $csp, $m);
        $response->assertSee('<meta name="csp-nonce" content="'.$m[1].'">', false);
        $this->assertStringContainsString("script-src 'self';", $csp);

        // A new nonce for every response.
        $this->assertNotSame($csp, $this->get('/')->headers->get('Content-Security-Policy'));
    }

    public function test_a_language_change_loads_the_page_in_full(): void
    {
        $this->get('/')->assertSee('<meta name="ms-locale" content="en" data-turbo-track="reload">', false);
        $this->get('/ar')->assertSee('<meta name="ms-locale" content="ar" data-turbo-track="reload">', false)
            ->assertSee('lang="en" hreflang="en" data-turbo="false"', false);
    }

    public function test_back_office_pages_carry_the_list_too_and_sign_out_is_a_full_load(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin')->assertOk()
            ->assertSee('/admin/messages/*', false)
            ->assertSee('id="logout-form" data-turbo="false"', false)
            ->assertDontSee('turbo-cache-control', false);
    }

    public function test_sign_in_pages_are_never_kept_in_the_page_cache(): void
    {
        $this->get('/login')->assertOk()->assertSee('<meta name="turbo-cache-control" content="no-cache">', false);
    }

    public function test_opening_a_message_ahead_of_a_click_is_refused_and_leaves_it_unread(): void
    {
        $this->actingAsStaff('admin');
        $message = ContactMessage::create(['name' => 'Sidi', 'email' => 'sidi@example.com', 'message' => 'Hello']);

        // Browsers (Sec-Purpose) and Turbo (X-Sec-Purpose) are both refused.
        $this->withHeader('Sec-Purpose', 'prefetch;prerender')
            ->get(route('admin.messages.show', $message))
            ->assertStatus(503);
        $this->withHeaders(['Sec-Purpose' => '', 'X-Sec-Purpose' => 'prefetch'])
            ->get(route('admin.messages.show', $message))
            ->assertStatus(503);
        $this->assertSame(MessageStatus::New, $message->fresh()->status);

        // A real click still opens it and marks it read.
        $this->withHeaders(['Sec-Purpose' => '', 'X-Sec-Purpose' => ''])->get(route('admin.messages.show', $message))->assertOk();
        $this->assertSame(MessageStatus::Read, $message->fresh()->status);
    }

    public function test_switching_language_ahead_of_a_click_is_refused(): void
    {
        $this->withHeader('X-Sec-Purpose', 'prefetch')->get(route('locale', 'ar'))->assertStatus(503);
        $this->withHeaders(['X-Sec-Purpose' => ''])->get(route('locale', 'ar'))->assertRedirect();
    }

    public function test_ordinary_pages_can_be_fetched_ahead_of_a_click(): void
    {
        $this->withHeader('X-Sec-Purpose', 'prefetch')->get('/courses')->assertOk();
    }

    public function test_a_page_fetched_ahead_of_a_click_is_not_remembered_as_the_previous_page(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin/courses')->assertOk();
        $this->withHeader('X-Sec-Purpose', 'prefetch')->get('/admin/sessions')->assertOk();

        $this->assertStringEndsWith('/admin/courses', session('_previous.url'));
    }
}
