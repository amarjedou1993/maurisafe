<?php

namespace Tests\Feature;

use App\Enums\MessageStatus;
use App\Models\ContactMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Instant page changes: pages made ready ahead of a click (speculation rules). */
class InstantPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_carry_the_preload_rules_and_the_policy_allows_them(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<script type="speculationrules">', false)
            ->assertSee('assets/js/instant.js', false)
            ->assertSee('"/lang/*"', false);

        $this->assertStringContainsString("script-src 'self' 'inline-speculation-rules'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_back_office_pages_carry_the_preload_rules_too(): void
    {
        $this->actingAsStaff('admin');

        $this->get('/admin')->assertOk()
            ->assertSee('<script type="speculationrules">', false)
            ->assertSee('"/admin/messages/*"', false);
    }

    public function test_opening_a_message_ahead_of_a_click_is_refused_and_leaves_it_unread(): void
    {
        $this->actingAsStaff('admin');
        $message = ContactMessage::create(['name' => 'Sidi', 'email' => 'sidi@example.com', 'message' => 'Hello']);

        $this->withHeader('Sec-Purpose', 'prefetch;prerender')
            ->get(route('admin.messages.show', $message))
            ->assertStatus(503);
        $this->assertSame(MessageStatus::New, $message->fresh()->status);

        // A real click still opens it and marks it read.
        $this->withHeaders(['Sec-Purpose' => ''])->get(route('admin.messages.show', $message))->assertOk();
        $this->assertSame(MessageStatus::Read, $message->fresh()->status);
    }

    public function test_switching_language_ahead_of_a_click_is_refused(): void
    {
        $this->withHeader('Sec-Purpose', 'prefetch')->get(route('locale', 'ar'))->assertStatus(503);
        $this->withHeaders(['Sec-Purpose' => ''])->get(route('locale', 'ar'))->assertRedirect();
    }

    public function test_ordinary_pages_can_be_made_ready_ahead_of_a_click(): void
    {
        $this->withHeader('Sec-Purpose', 'prefetch;prerender')->get('/courses')->assertOk();
    }
}
