<?php

namespace Tests\Feature\Site;

use App\Enums\CourseStatus;
use App\Enums\SessionStatus;
use App\Models\Course;
use App\Models\CourseSession;
use Database\Seeders\CourseCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CourseCatalogSeeder::class);
    }

    private function makeSession(string $slug, array $attributes = []): CourseSession
    {
        return CourseSession::create($attributes + [
            'course_id' => Course::where('slug', $slug)->value('id'),
            'starts_on' => today()->addDays(10),
            'language' => 'en',
            'city' => 'Nouakchott',
            'status' => SessionStatus::Scheduled,
            'is_public' => true,
        ]);
    }

    public function test_every_public_page_loads_in_english_and_arabic(): void
    {
        $this->makeSession('basic-first-aid-cpr-aed');

        foreach (['', '/ar'] as $prefix) {
            foreach (['/', '/about', '/courses', '/courses/basic-first-aid-cpr-aed', '/reserve', '/reserve?type=private_session', '/contact'] as $path) {
                $url = rtrim($prefix.$path, '/') ?: '/';
                $this->get($url)->assertOk();
            }
        }
    }

    public function test_phone_action_bar_faq_and_stand_in_photos(): void
    {
        $session = $this->makeSession('basic-first-aid-cpr-aed');

        // Course page: action bar names the next date, FAQ answers the usual questions.
        $this->get('/courses/basic-first-aid-cpr-aed')
            ->assertSee('data-actionbar', false)
            ->assertSee('reserve?session='.$session->id, false)
            ->assertSee('Questions people ask')
            ->assertSee('Do I pay when I reserve?');
        $this->get('/ar/courses/basic-first-aid-cpr-aed')->assertSee('أسئلة شائعة');

        // The booking form has its own button, so no action bar there.
        $this->get('/reserve')->assertDontSee('data-actionbar', false);

        // Until the client's photos arrive, stock photos stand in, with a phone-size copy.
        $this->get('/')
            ->assertSee('assets/img/photos/stock/hero-home.webp', false)
            ->assertSee('hero-home-720.webp', false)
            ->assertSee('fetchpriority="high"', false);
    }

    public function test_arabic_pages_are_right_to_left_with_arabic_text(): void
    {
        $this->get('/ar')
            ->assertOk()
            ->assertSee('<html lang="ar" dir="rtl">', false)
            ->assertSee('موريسيف')
            ->assertSee('الدورات القادمة في نواكشوط');

        $this->get('/ar/courses/basic-first-aid-cpr-aed')
            ->assertSee('الإسعافات الأولية الأساسية والإنعاش القلبي الرئوي ومزيل الرجفان');
    }

    public function test_the_url_decides_the_language_not_the_session(): void
    {
        $this->get('/ar')->assertSee('dir="rtl"', false);
        $this->get('/')->assertSee('<html lang="en" dir="ltr">', false);
    }

    public function test_pages_carry_seo_tags(): void
    {
        $this->get('/courses/basic-first-aid-cpr-aed')
            ->assertSee('<title>Basic First Aid, CPR &amp; AED course in Nouakchott · Maurisafe</title>', false)
            ->assertSee('<meta name="description"', false)
            ->assertSee('<link rel="canonical" href="http://localhost/courses/basic-first-aid-cpr-aed">', false)
            ->assertSee('hreflang="ar" href="http://localhost/ar/courses/basic-first-aid-cpr-aed"', false)
            ->assertSee('hreflang="x-default" href="http://localhost/courses/basic-first-aid-cpr-aed"', false)
            ->assertSee('"@type":"Course"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertDontSee('name="robots"', false);

        $this->get('/ar/courses/basic-first-aid-cpr-aed')
            ->assertSee('<link rel="canonical" href="http://localhost/ar/courses/basic-first-aid-cpr-aed">', false);
    }

    public function test_home_lists_upcoming_public_sessions_only(): void
    {
        $this->makeSession('basic-first-aid-cpr-aed', ['starts_on' => today()->addDays(5)]);
        $this->makeSession('health-and-safety-awareness', ['starts_on' => today()->subDay()]);              // past
        $this->makeSession('work-at-height', ['is_public' => false]);                       // private
        $this->makeSession('working-in-confined-spaces', ['status' => SessionStatus::Cancelled]); // cancelled

        $response = $this->get('/');
        $table = substr($response->getContent(), strpos($response->getContent(), 'id="upcoming"'), 8000);
        $table = substr($table, 0, strpos($table, '</section>'));

        $this->assertStringContainsString('Basic First Aid, CPR &amp; AED', $table);
        $this->assertStringNotContainsString('Health and Safety Awareness', $table);
        $this->assertStringNotContainsString('Work at Height', $table);
        $this->assertStringNotContainsString('Confined Spaces', $table);
    }

    public function test_draft_and_archived_courses_are_hidden(): void
    {
        $course = Course::where('slug', 'risk-assessment-permit-to-work')->first();
        $this->makeSession('risk-assessment-permit-to-work');

        foreach ([CourseStatus::Draft, CourseStatus::Archived] as $status) {
            $course->update(['status' => $status]);
            $this->get('/courses/risk-assessment-permit-to-work')->assertNotFound();
            $this->get('/courses')->assertDontSee('Permit-to-Work');
            $this->get('/')->assertDontSee('Permit-to-Work');
            $this->get('/sitemap.xml')->assertDontSee('risk-assessment-permit-to-work');
        }

        $course->update(['status' => CourseStatus::Published, 'published_at' => now()->addWeek()]);
        $this->get('/courses/risk-assessment-permit-to-work')->assertNotFound();
    }

    public function test_empty_calendar_offers_a_private_session(): void
    {
        $this->get('/')->assertOk()->assertSee('New public dates are being scheduled');
        $this->get('/reserve')->assertOk()->assertSee('No public dates are open right now.');
    }

    public function test_sitemap_lists_every_page_in_both_languages(): void
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml);
        $locs = array_map('strval', $xml->xpath('//*[local-name()="loc"]'));

        $this->assertContains('http://localhost', $locs);
        $this->assertContains('http://localhost/ar', $locs);
        $this->assertContains('http://localhost/courses/basic-first-aid-cpr-aed', $locs);
        $this->assertContains('http://localhost/ar/courses/basic-first-aid-cpr-aed', $locs);
        $this->assertCount(2 * (5 + 5), $locs);
        $this->assertContains('http://localhost/ar/about', $locs);
        foreach ($locs as $loc) {
            $this->assertStringNotContainsString('/login', $loc);
        }
    }

    public function test_sitemap_is_valid_xml_with_hreflang_links(): void
    {
        $content = $this->get('/sitemap.xml')->getContent();

        $this->assertStringStartsWith('<?xml version="1.0" encoding="UTF-8"?>', $content);
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml);
        $xml->registerXPathNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
        $xml->registerXPathNamespace('xhtml', 'http://www.w3.org/1999/xhtml');
        $links = $xml->xpath('//s:url[s:loc="http://localhost/ar/courses/basic-first-aid-cpr-aed"]/xhtml:link');
        $this->assertSame(['en', 'ar', 'x-default'], array_map(fn ($l) => (string) $l['hreflang'], $links));
    }

    /** "<?xml" in a template is read as PHP code where short_open_tag is on (XAMPP, some hosts). */
    public function test_no_view_contains_a_php_short_open_tag(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views')));
        foreach ($files as $file) {
            if ($file->isFile()) {
                $this->assertDoesNotMatchRegularExpression('/<\?(?!php|=)/', file_get_contents($file->getPathname()), $file->getPathname());
            }
        }
    }

    public function test_course_page_shows_the_clients_course_at_a_glance(): void
    {
        $this->get('/courses/work-at-height')
            ->assertOk()
            ->assertSee('Highfield Level 1 International Award in Work at Height')
            ->assertSee('Course at a glance')
            ->assertSee('Highfield Qualifications (UK)')
            ->assertSee('30-minute multiple-choice exam (15 questions; 60% pass, 80% distinction)')
            ->assertSee('Nouakchott training center or on-site at client locations (Arabic, French and English)')
            ->assertSee('What you will learn')
            ->assertSee('Planning and following a Safe System of Work (SSOW)')
            ->assertSee('Request Group Booking / Course Dates');

        $this->get('/ar/courses/working-in-confined-spaces')
            ->assertOk()
            ->assertSee('شهادة Highfield الدولية من المستوى الأول في العمل في الأماكن المحصورة')
            ->assertSee('الدورة في لمحة')
            ->assertSee('اطلب حجزًا جماعيًا / مواعيد الدورة');
    }

    public function test_reseeding_moves_a_renamed_course_instead_of_duplicating_it(): void
    {
        $course = Course::where('slug', 'work-at-height')->first();
        $course->update(['slug' => 'working-at-height-fall-protection']);
        $session = $this->makeSession('working-at-height-fall-protection');

        $this->seed(CourseCatalogSeeder::class);

        $this->assertSame(5, Course::count());
        $this->assertSame('work-at-height', $session->fresh()->course->slug);
    }

    public function test_home_hero_and_about_use_the_clients_copy(): void
    {
        $this->get('/')
            ->assertSee('International Health & <span class="ms-sline">Safety</span> Training in Mauritania.', false)
            ->assertSee('Equip your workforce with globally recognized certifications.')
            ->assertSee('About Maurisafe Training')
            ->assertSee('Core values')
            ->assertSee('Prevention First')
            ->assertDontSee('Bilingual Delivery')
            ->assertSee('Industry-Experienced Trainers')
            ->assertDontSee('frontline industrial experience')
            ->assertDontSee('Highfield Accredited')
            ->assertSee('training languages')
            ->assertSee('Arabic, French & English')
            ->assertSee('<span data-count="3">3</span>', false)
            ->assertSee('High-Risk Sectors Served')
            ->assertDontSee('high-risk sectors served')
            ->assertSee('href="http://localhost/about"', false);

        $this->get('/about')
            ->assertOk()
            ->assertSee('<h1', false)
            ->assertSee('dedicated to developing competent workforces')
            ->assertSee('Led by HSE practitioners with 18+ years of field experience')
            ->assertSee('Accredited Standards')
            ->assertSee('Practical, Field-Led Instruction')
            ->assertSee('Flexible Formats')
            ->assertSee('through live online sessions');

        $this->get('/ar/about')->assertOk()->assertSee('أبرز ما يميزنا')->assertSee('تدريب بثلاث لغات');
    }

    public function test_the_fire_safety_course_is_gone_everywhere(): void
    {
        $this->assertNull(Course::where('slug', 'basic-fire-safety-emergency-response')->first());

        foreach (['/', '/courses', '/ar/courses', '/reserve?type=private_session', '/sitemap.xml'] as $url) {
            $this->get($url)->assertDontSee('Fire Safety')->assertDontSee('basic-fire-safety-emergency-response');
        }
        $this->get('/courses/basic-fire-safety-emergency-response')->assertNotFound();
    }

    public function test_reseeding_removes_the_dropped_fire_course_from_an_existing_database(): void
    {
        Course::create(['slug' => 'basic-fire-safety-emergency-response', 'status' => CourseStatus::Published])
            ->translations()->create(['locale' => 'en', 'title' => 'Basic Fire Safety & Emergency Response']);

        $this->seed(CourseCatalogSeeder::class);

        $this->get('/courses')->assertDontSee('Fire Safety');
        $this->assertSoftDeleted('courses', ['slug' => 'basic-fire-safety-emergency-response']);
    }

    public function test_robots_txt_keeps_crawlers_out_of_staff_areas(): void
    {
        $robots = file_get_contents(public_path('robots.txt'));

        foreach (['/login', '/admin', '/review'] as $path) {
            $this->assertStringContainsString("Disallow: {$path}", $robots);
        }
        $this->assertStringContainsString('Sitemap: https://maurisafe.com/sitemap.xml', $robots);
    }

    public function test_staff_pages_are_noindex(): void
    {
        $this->get('/login')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }

    public function test_old_site_addresses_redirect(): void
    {
        $this->get('/basic-first-aid')->assertRedirect('/courses/basic-first-aid-cpr-aed')->assertStatus(301);
        $this->get('/fire-safety')->assertRedirect('/courses')->assertStatus(301);
        $this->get('/inscription')->assertRedirect('/reserve');
    }

    public function test_language_switch_links_to_the_same_page(): void
    {
        $this->get('/courses/basic-first-aid-cpr-aed')
            ->assertSee('href="http://localhost/ar/courses/basic-first-aid-cpr-aed" lang="ar" hreflang="ar"', false);
    }

    public function test_logo_links_to_home_in_the_current_language(): void
    {
        $pages = ['/' => 'site.en.home', '/courses' => 'site.en.home', '/ar' => 'site.ar.home', '/ar/courses' => 'site.ar.home'];
        foreach ($pages as $url => $home) {
            $html = $this->get($url)->assertOk()->getContent();
            preg_match_all('/<a href="([^"]*)" class="ms-logo/', $html, $m);
            $this->assertCount(2, $m[1], "header and footer logos on {$url}");
            foreach ($m[1] as $href) {
                $this->assertSame(route($home), $href, "logo link on {$url}");
            }
        }
    }

    public function test_logo_image_has_no_fixed_width_or_height(): void
    {
        $html = $this->get('/')->getContent();
        preg_match_all('/<img src="[^"]*maurisafe-logo[^"]*"[^>]*>/', $html, $m);
        $this->assertNotEmpty($m[0]);
        foreach ($m[0] as $img) {
            $this->assertDoesNotMatchRegularExpression('/\s(width|height)=/', $img);
        }
    }

    public function test_unknown_pages_get_a_friendly_404(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('Page not found');
    }

    public function test_the_official_highfield_badge_is_shown_where_accreditation_is(): void
    {
        $dark = 'assets/img/highfield-approved-centre-768.png';
        $light = 'assets/img/highfield-approved-centre-light-768.png';

        $this->get('/')->assertSee($dark, false)->assertSee($light, false)->assertSee('width="1536" height="397"', false);
        $this->get('/about')->assertSee($dark, false);
        $this->get('/ar/about')->assertSee('alt="مركز معتمد من Highfield"', false);

        $highfield = Course::where('accreditation', 'highfield')->firstOrFail();
        $own = Course::where('accreditation', 'maurisafe')->firstOrFail();
        $this->get($highfield->url())->assertSee('ms-highfield--hero', false);
        $this->get($own->url())->assertDontSee('ms-highfield--hero', false);

        foreach (['highfield-approved-centre', 'highfield-approved-centre-light'] as $name) {
            foreach (['.png' => 1536, '-768.png' => 768] as $suffix => $width) {
                [$w, $h] = getimagesize(public_path("assets/img/{$name}{$suffix}"));
                $this->assertSame($width, $w);
                $this->assertEqualsWithDelta(1536 / 397, $w / $h, 0.01);
            }
        }
    }
}
