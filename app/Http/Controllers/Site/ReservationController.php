<?php

namespace App\Http\Controllers\Site;

use App\Enums\RequestType;
use App\Enums\TrainingLanguage;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
use App\Support\PublicRequestMailer;
use App\Support\StructuredData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * "Reserve a seat": a request for a seat on a public session, or for a private
 * session for a team. It is stored for the office to follow up; no account is made.
 */
class ReservationController extends Controller
{
    public function create(Request $request): View
    {
        $sessions = CourseSession::publicUpcoming()->with('course.translations')
            ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')
            ->orderBy('starts_on')->get();
        $courses = Course::published()->ordered()->with('translations')->get();

        // Pre-select from links such as /reserve?session=12 or /reserve?course=basic-fire-safety&type=private_session
        $selectedSession = $sessions->firstWhere('id', (int) $request->query('session'));
        $selectedCourse = $courses->firstWhere('slug', (string) $request->query('course'));
        if (! $selectedSession && $selectedCourse) {
            $selectedSession = $sessions->firstWhere('course_id', $selectedCourse->id);
        }

        $type = $request->query('type') === RequestType::PrivateSession->value || $sessions->isEmpty()
            ? RequestType::PrivateSession
            : RequestType::PublicSeat;

        return view('site.reserve', [
            'sessions' => $sessions,
            'courses' => $courses,
            'selectedSession' => $selectedSession,
            'selectedCourse' => $selectedCourse ?? $selectedSession?->course,
            'type' => $type,
            'schema' => StructuredData::graph(StructuredData::breadcrumbs([
                __('Home') => localized_route('home'),
                __('Reserve a seat') => localized_route('reserve'),
            ])),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // Bots fill every field, people never see this one.
        if ($request->filled('website')) {
            return redirect(localized_route('reserve'))->with('sent', true);
        }

        $private = $request->input('request_type') === RequestType::PrivateSession->value;

        $data = $request->validate([
            'request_type' => ['required', Rule::enum(RequestType::class)],
            'course_session_id' => [
                Rule::requiredIf(! $private), 'nullable', 'integer',
                Rule::exists('course_sessions', 'id')->where(fn ($q) => $q->whereIn('id', CourseSession::publicUpcoming()->select('id'))),
            ],
            'course_id' => [
                'nullable', 'integer',
                Rule::exists('courses', 'id')->where(fn ($q) => $q->whereIn('id', Course::published()->select('id'))),
            ],
            'seats' => [Rule::requiredIf(! $private), 'nullable', 'integer', 'min:1', 'max:30'],
            'participants' => [Rule::requiredIf($private), 'nullable', 'integer', 'min:1', 'max:500'],
            'preferred_dates' => ['nullable', 'string', 'max:120'],
            'training_language' => ['nullable', Rule::in(array_map(fn (TrainingLanguage $l) => $l->value, TrainingLanguage::offered()))],
            'location_preference' => ['nullable', Rule::in(['our_centre', 'client_site', 'online'])],
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['nullable', 'email:rfc', 'max:160'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\s().-]{6,30}$/'],
            'company' => ['nullable', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [], [
            'course_session_id' => __('course and session'),
            'course_id' => __('program'),
            'seats' => __('number of seats'),
            'participants' => __('number of participants'),
            'full_name' => __('full name'),
            'phone' => __('phone number'),
        ]);

        $session = $private ? null : CourseSession::with('course.translations')->find($data['course_session_id']);
        $course = $session?->course ?? (isset($data['course_id']) ? Course::with('translations')->find($data['course_id']) : null);

        $registration = Registration::create([
            'request_type' => $data['request_type'],
            'course_session_id' => $session?->id,
            'course_id' => $course?->id,
            'participants' => $private ? $data['participants'] : $data['seats'],
            'preferred_dates' => $private ? ($data['preferred_dates'] ?? null) : null,
            'training_language' => $private ? ($data['training_language'] ?? null) : $session?->language->value,
            'location_preference' => $private ? ($data['location_preference'] ?? null) : null,
            'full_name' => $data['full_name'],
            'email' => $data['email'] ?? null,
            'phone' => $data['phone'],
            'company' => $data['company'] ?? null,
            'message' => $data['message'] ?? null,
            'locale' => app()->getLocale(),
            'status' => 'new',
            'ip_address' => $request->ip(),
        ]);

        PublicRequestMailer::send(
            $private ? 'Private session request #'.$registration->id : 'Seat request #'.$registration->id,
            [
                'Type' => $private ? 'Private session for a team' : 'Seat on a public course',
                'Course' => $course?->translation('en')->title ?? 'Custom / site-specific program',
                'Session' => $session ? $session->starts_on->toDateString().' ('.$session->language->name.')' : null,
                'Participants' => $registration->participants,
                'Preferred dates' => $registration->preferred_dates,
                'Training language' => $registration->training_language,
                'Location' => $registration->location_preference,
                'Name' => $registration->full_name,
                'Phone' => $registration->phone,
                'Email' => $registration->email,
                'Company' => $registration->company,
                'Message' => $registration->message,
                'Site language' => $registration->locale,
            ],
            $registration->email,
        );

        return redirect(localized_route('reserve'))->with('sent', true);
    }
}
