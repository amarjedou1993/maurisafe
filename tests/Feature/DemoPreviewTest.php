<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use App\Support\Demo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Private preview (live demo on demo.maurisafe.com): password page, noindex, demo data.
 */
class DemoPreviewTest extends TestCase
{
    use RefreshDatabase;

    private function preview(?string $password = 'tea-in-nouakchott'): void
    {
        config(['maurisafe.demo.enabled' => true, 'maurisafe.demo.password' => $password]);
    }

    public function test_the_real_site_has_no_gate_and_no_noindex_header(): void
    {
        $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_a_preview_without_password_is_open_but_never_indexed(): void
    {
        $this->preview(null);

        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_visitors_see_the_password_page_first(): void
    {
        $this->preview();

        $this->get('/courses')
            ->assertStatus(401)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Private preview')
            ->assertSee('name="to" value="/courses"', false)
            ->assertDontSee('tea-in-nouakchott');

        $this->get('/login')->assertStatus(401);
    }

    public function test_the_right_password_lets_the_browser_in(): void
    {
        $this->preview();

        $response = $this->post('/preview', ['password' => 'tea-in-nouakchott', 'to' => '/courses']);
        $response->assertRedirect('/courses')->assertCookie(Demo::COOKIE);

        $this->withCookie(Demo::COOKIE, Demo::pass())->get('/courses')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    public function test_a_wrong_password_shows_an_error_and_sets_nothing(): void
    {
        $this->preview();

        $this->post('/preview', ['password' => 'guess', 'to' => '/courses'])
            ->assertRedirect('/courses')
            ->assertSessionHasErrors('password')
            ->assertCookieMissing(Demo::COOKIE);
    }

    public function test_it_only_sends_people_back_to_this_site(): void
    {
        $this->preview();

        $this->post('/preview', ['password' => 'tea-in-nouakchott', 'to' => '//evil.example/x'])->assertRedirect('/');
        $this->post('/preview', ['password' => 'tea-in-nouakchott', 'to' => 'https://evil.example'])->assertRedirect('/');
    }

    public function test_changing_the_password_locks_old_browsers_out(): void
    {
        $this->preview();
        $old = Demo::pass();

        $this->preview('a-new-password');

        $this->withCookie(Demo::COOKIE, $old)->get('/')->assertStatus(401);
    }

    public function test_the_language_switch_works_before_the_password(): void
    {
        $this->preview();

        $this->get('/lang/ar')->assertRedirect();
    }

    public function test_demo_data_is_refused_on_the_real_site(): void
    {
        $this->app['env'] = 'production';
        config(['maurisafe.demo.enabled' => false]);

        $this->artisan('maurisafe:demo-data')->assertFailed();
        $this->assertSame(0, User::count());
    }

    public function test_demo_data_on_a_preview_server_locks_the_sample_accounts(): void
    {
        $this->app['env'] = 'production';
        $this->preview();

        $this->artisan('maurisafe:demo-data')->assertSuccessful();

        $sample = User::where('email', 'super@maurisafe.test')->firstOrFail();
        $this->assertFalse(password_verify('password', $sample->password));
        $this->assertGreaterThan(0, Course::count());
    }
}
