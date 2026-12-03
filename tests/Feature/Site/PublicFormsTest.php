<?php

namespace Tests\Feature\Site;

use App\Enums\RequestType;
use App\Enums\SessionStatus;
use App\Mail\NewPublicRequest;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
use Database\Seeders\CourseCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicFormsTest extends TestCase
{
    use RefreshDatabase;

    private CourseSession $session;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(CourseCatalogSeeder::class);
        $this->session = CourseSession::create([
            'course_id' => Course::where('slug', 'basic-first-aid-cpr-aed')->value('id'),
            'starts_on' => today()->addDays(10),
            'language' => 'en',
            'status' => SessionStatus::Scheduled,
            'is_public' => true,
        ]);
    }

    private function seat(array $overrides = []): array
    {
        return $overrides + [
            'request_type' => 'public_seat',
            'course_session_id' => $this->session->id,
            'seats' => 2,
            'full_name' => 'Mohamed Ould Ahmed',
            'phone' => '+222 46 00 00 00',
            'email' => 'mohamed@example.com',
            'company' => 'SNIM',
        ];
    }

    public function test_reserve_page_preselects_the_session_from_the_link(): void
    {
        $this->get('/reserve?session='.$this->session->id)
            ->assertOk()
            ->assertSee('name="course_session_id" value="'.$this->session->id.'" checked', false);
    }

    public function test_a_seat_request_is_stored(): void
    {
        $this->post('/reserve', $this->seat())->assertRedirect('/reserve')->assertSessionHas('sent');

        $r = Registration::sole();
        $this->assertSame(RequestType::PublicSeat, $r->request_type);
        $this->assertSame($this->session->id, $r->course_session_id);
        $this->assertSame($this->session->course_id, $r->course_id);
        $this->assertSame(2, $r->participants);
        $this->assertSame('en', $r->training_language);
        $this->assertSame('en', $r->locale);
        $this->assertSame('new', $r->status->value);

        $this->get('/reserve')->assertSee('Request received');
    }

    public function test_a_private_session_request_is_stored_from_the_arabic_page(): void
    {
        $course = Course::where('slug', 'work-at-height')->first();

        $this->post('/ar/reserve', [
            'request_type' => 'private_session',
            'course_id' => $course->id,
            'participants' => 12,
            'preferred_dates' => 'آخر يناير',
            'training_language' => 'ar',
            'location_preference' => 'client_site',
            'full_name' => 'أحمد',
            'phone' => '46000000',
        ])->assertRedirect('/ar/reserve');

        $r = Registration::sole();
        $this->assertSame(RequestType::PrivateSession, $r->request_type);
        $this->assertNull($r->course_session_id);
        $this->assertSame($course->id, $r->course_id);
        $this->assertSame(12, $r->participants);
        $this->assertSame('client_site', $r->location_preference);
        $this->assertSame('ar', $r->locale);
    }

    public function test_a_private_request_can_ask_for_a_live_online_session(): void
    {
        $this->post('/reserve', [
            'request_type' => 'private_session', 'participants' => 8, 'location_preference' => 'online',
            'full_name' => 'Team Lead', 'phone' => '46000000',
        ])->assertSessionHasNoErrors();

        $this->assertSame('online', Registration::sole()->location_preference);
    }

    public function test_training_is_offered_in_arabic_and_english_only(): void
    {
        $this->get('/reserve')
            ->assertSee('<option value="ar"', false)
            ->assertSee('<option value="en" selected', false)
            ->assertDontSee('<option value="fr"', false);

        $this->get('/ar/reserve')->assertSee('<option value="ar" selected', false);

        $this->post('/reserve', [
            'request_type' => 'private_session', 'participants' => 8, 'training_language' => 'fr',
            'full_name' => 'Team Lead', 'phone' => '46000000',
        ])->assertSessionHasErrors('training_language');
    }

    public function test_a_private_request_can_be_for_a_custom_program(): void
    {
        $this->post('/reserve', [
            'request_type' => 'private_session', 'course_id' => '', 'participants' => 30,
            'full_name' => 'HSE Manager', 'phone' => '46000000',
        ])->assertSessionHasNoErrors();

        $this->assertNull(Registration::sole()->course_id);
    }

    public function test_seat_requests_need_a_bookable_session_and_contact_details(): void
    {
        $this->post('/reserve', ['request_type' => 'public_seat'])
            ->assertSessionHasErrors(['course_session_id', 'seats', 'full_name', 'phone']);

        $past = CourseSession::create([
            'course_id' => $this->session->course_id, 'starts_on' => today()->subDays(3),
            'language' => 'en', 'status' => SessionStatus::Scheduled, 'is_public' => true,
        ]);
        $hidden = CourseSession::create([
            'course_id' => $this->session->course_id, 'starts_on' => today()->addDays(3),
            'language' => 'en', 'status' => SessionStatus::Scheduled, 'is_public' => false,
        ]);

        foreach ([$past, $hidden] as $session) {
            $this->post('/reserve', $this->seat(['course_session_id' => $session->id]))->assertSessionHasErrors('course_session_id');
        }
        $this->post('/reserve', $this->seat(['phone' => 'call me']))->assertSessionHasErrors('phone');
        $this->post('/reserve', $this->seat(['seats' => 500]))->assertSessionHasErrors('seats');

        $this->assertSame(0, Registration::count());
    }

    public function test_arabic_validation_messages(): void
    {
        $this->from('/ar/reserve')->post('/ar/reserve', ['request_type' => 'public_seat'])->assertRedirect('/ar/reserve');
        $this->get('/ar/reserve')->assertSee('يرجى مراجعة الحقول المحددة.');
    }

    public function test_bots_filling_the_hidden_field_are_ignored(): void
    {
        $this->post('/reserve', $this->seat(['website' => 'http://spam.example']))->assertRedirect('/reserve');
        $this->post('/contact', ['name' => 'x', 'email' => 'a@b.co', 'message' => 'buy now buy now', 'website' => 'x'])->assertRedirect('/contact');

        $this->assertSame(0, Registration::count());
        $this->assertSame(0, ContactMessage::count());
    }

    public function test_contact_messages_are_stored(): void
    {
        $this->post('/contact', [
            'subject' => 'consultancy', 'name' => 'Aminetou', 'phone' => '+222 22 00 00 00',
            'message' => 'We need an HSE plan for a tender next month.',
        ])->assertRedirect('/contact')->assertSessionHas('sent');

        $m = ContactMessage::sole();
        $this->assertSame('consultancy', $m->subject);
        $this->assertSame('new', $m->status->value);
    }

    public function test_contact_needs_a_way_to_reply(): void
    {
        $this->post('/contact', ['name' => 'A', 'message' => 'Hello, please call me back.'])
            ->assertSessionHasErrors(['email', 'phone']);
    }

    public function test_staff_get_an_email_copy_when_configured(): void
    {
        Mail::fake();

        $this->post('/reserve', $this->seat());
        Mail::assertNothingSent();

        config(['maurisafe.notify_email' => 'office@maurisafe.test']);
        $this->post('/reserve', $this->seat());

        Mail::assertSent(NewPublicRequest::class, fn ($mail) => $mail->hasTo('office@maurisafe.test')
            && str_contains($mail->heading, 'Seat request')
            && $mail->hasReplyTo('mohamed@example.com'));
    }

    public function test_forms_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/contact', ['name' => 'A', 'email' => 'a@b.co', 'message' => 'Hello there, a question.']);
        }
        $this->post('/contact', ['name' => 'A', 'email' => 'a@b.co', 'message' => 'Hello there, a question.'])->assertStatus(429);
    }
}
