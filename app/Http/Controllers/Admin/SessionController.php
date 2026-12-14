<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CourseStatus;
use App\Enums\DeliveryMode;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Enums\TrainingLanguage;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\CourseTranslation;
use App\Support\Audit;
use App\Support\ListView;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Course sessions: the dated runs of a course. Public, scheduled, future
 * sessions of a published course appear on the public site by themselves.
 */
class SessionController extends Controller
{
    public const CURRENCIES = ['MRU', 'EUR', 'USD'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'when' => ['nullable', 'in:upcoming,past,cancelled,all'],
            'course' => ['nullable', 'integer'],
            'visibility' => ['nullable', 'in:public,private'],
            'language' => ['nullable', Rule::enum(TrainingLanguage::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $when = $filters['when'] ?? 'upcoming';

        $list = ListView::from($request, [
            'date' => 'starts_on',
            'course' => fn ($q, $dir) => $q->orderBy(CourseTranslation::select('title')->whereColumn('course_id', 'course_sessions.course_id')
                ->where('locale', app()->getLocale())->limit(1), $dir),
            'seats' => 'requested_seats',
        ], 'date', $when === 'upcoming' ? 'asc' : 'desc');

        // Archived sessions, and the sessions of archived courses, live on the Archive page.
        $base = fn () => CourseSession::query()
            ->active()
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->when($filters['visibility'] ?? null, fn ($q, $v) => $q->where('is_public', $v === 'public'))
            ->when($filters['language'] ?? null, fn ($q, $l) => $q->where('language', $l))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('starts_on', '<=', $d))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('reference', 'like', $like)->orWhere('location', 'like', $like)
                    ->orWhere('city', 'like', $like)->orWhere('instructor_name', 'like', $like)
                    ->orWhereHas('course.translations', fn ($t) => $t->where('title', 'like', $like)));
            });

        $scopes = self::scopes();

        $sessions = $list->paginate($base()
            ->tap($scopes[$when])
            ->with('course.translations')
            ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', RegistrationStatus::Declined->value)], 'participants')
            ->withCount(['registrations as new_requests' => fn ($q) => $q->where('status', RegistrationStatus::New->value)]));

        $counts = [];
        foreach ($scopes as $key => $scope) {
            $counts[$key] = $base()->tap($scope)->count();
        }

        return view('admin.sessions.index', [
            'sessions' => $sessions,
            'list' => $list,
            'filters' => $filters,
            'when' => $when,
            'counts' => $counts,
            'courses' => $this->courseOptions(),
        ]);
    }

    /** @return array<string, \Closure(Builder): mixed> */
    private static function scopes(): array
    {
        return [
            'upcoming' => fn (Builder $q) => $q->where('status', SessionStatus::Scheduled)->whereDate('starts_on', '>=', today()),
            'past' => fn (Builder $q) => $q->where('status', '!=', SessionStatus::Cancelled)
                ->where(fn ($w) => $w->where('status', SessionStatus::Completed)->orWhereDate('starts_on', '<', today())),
            'cancelled' => fn (Builder $q) => $q->where('status', SessionStatus::Cancelled),
            'all' => fn (Builder $q) => $q,
        ];
    }

    /** Sessions that may go to the archive: finished, cancelled, or already in the past. */
    private static function archivable(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->whereIn('status', [SessionStatus::Completed, SessionStatus::Cancelled])
            ->orWhereDate('ends_on', '<', today())
            ->orWhere(fn ($x) => $x->whereNull('ends_on')->whereDate('starts_on', '<', today())));
    }

    public function archive(Request $request, CourseSession $session): RedirectResponse
    {
        if ($session->archived_at) {
            return back()->with('status', __('Nothing to change.'));
        }
        if (! $session->canBeArchived()) {
            return back()->withErrors(['action' => __('Only past or cancelled sessions can be archived. Cancel this session first if it will not run.')]);
        }

        $session->forceFill(['archived_at' => now()])->save();
        Audit::record('session.archived', $session, [], ['course' => $session->course?->translation('en')->title, 'starts_on' => $session->starts_on->toDateString()]);

        return redirect()->route('admin.sessions.index', $request->only('when'))
            ->with('status', __('Session moved to the archive. Find it under Archive in the menu.'));
    }

    /** Move every finished or cancelled session out of the main list at once. */
    public function archivePast(Request $request): RedirectResponse
    {
        $when = $request->input('when') === 'cancelled' ? 'cancelled' : 'past';
        $ids = CourseSession::active()->tap(self::scopes()[$when])->tap(fn ($q) => self::archivable($q))->pluck('id');
        if ($ids->isNotEmpty()) {
            CourseSession::whereIn('id', $ids)->update(['archived_at' => now()]);
            Audit::record('session.archived', null, [], ['sessions' => (string) $ids->count(), 'via' => 'archive_all_past']);
        }

        return redirect()->route('admin.sessions.index', ['when' => $when])
            ->with('status', trans_choice('{0} Nothing to archive.|{1} 1 session moved to the archive.|[2,*] :count sessions moved to the archive.', $ids->count()));
    }

    public function restore(Request $request, CourseSession $session): RedirectResponse
    {
        if ($session->archived_at) {
            $session->forceFill(['archived_at' => null])->save();
            Audit::record('session.restored', $session, [], ['course' => $session->course?->translation('en')->title, 'starts_on' => $session->starts_on->toDateString()]);
        }

        return redirect()->route('admin.archive.index', ['type' => 'sessions'])
            ->with('status', __('Session restored. It is back in the Sessions list.'));
    }

    public function create(Request $request): View
    {
        $session = new CourseSession([
            'course_id' => $request->integer('course') ?: null,
            'language' => TrainingLanguage::Arabic,
            'delivery_mode' => DeliveryMode::InPerson,
            'city' => 'Nouakchott',
            'location' => 'Maurisafe training centre',
            'currency' => 'MRU',
            'capacity' => 16,
            'start_time' => '08:30',
            'is_public' => true,
            'status' => SessionStatus::Scheduled,
        ]);

        // "Schedule another like this": copy everything but the dates and reference.
        if ($from = CourseSession::find($request->integer('from'))) {
            $session->fill(Arr::except($from->only($from->getFillable()), ['reference', 'starts_on', 'ends_on', 'status', 'notes']));
        }

        return view('admin.sessions.create', ['session' => $session, 'courses' => $this->courseOptions(), 'copied' => (bool) $from]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $session = CourseSession::create($data + ['created_by' => $request->user()->getKey(), 'status' => SessionStatus::Scheduled]);
        $session->load('course.translations');

        Audit::record('session.created', $session, [], $this->auditValues($session));

        return redirect()->route('admin.sessions.edit', $session)->with('status', $this->savedMessage($session, __('Session scheduled.')));
    }

    public function edit(CourseSession $session): View
    {
        $session->load(['course.translations']);

        return view('admin.sessions.edit', [
            'session' => $session,
            'courses' => $this->courseOptions($session->course_id),
            'requests' => $session->registrations()->latest('id')->limit(30)->get(),
            'history' => AuditLog::with('user')->where('auditable_type', $session->getMorphClass())
                ->where('auditable_id', $session->getKey())->latest('id')->limit(8)->get(),
        ]);
    }

    public function update(Request $request, CourseSession $session): RedirectResponse
    {
        $data = $this->validated($request, $session);
        $before = $this->auditValues($session);

        $session->fill($data)->save();
        $session->load('course.translations');
        $after = $this->auditValues($session);

        $changed = array_keys(array_filter($after, fn ($v, $k) => ($before[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));
        if ($changed) {
            $action = ($data['status'] ?? null) === SessionStatus::Cancelled->value && $before['status'] !== 'cancelled' ? 'session.cancelled' : 'session.updated';
            Audit::record($action, $session, Arr::only($before, $changed), Arr::only($after, $changed));
        }

        return redirect()->route('admin.sessions.edit', $session)
            ->with('status', $changed ? $this->savedMessage($session, __('Changes saved.')) : __('Nothing to change.'));
    }

    public function destroy(CourseSession $session): RedirectResponse
    {
        if ($session->registrations()->exists()) {
            return back()->withErrors(['action' => __('This session has requests, so it cannot be deleted. Cancel it instead: the requests stay linked to it.')]);
        }

        Audit::record('session.deleted', $session, $this->auditValues($session->load('course.translations')));
        $session->delete();

        if (request('back') === 'archive') {
            return redirect()->route('admin.archive.index', ['type' => 'sessions'])->with('status', __('Session deleted.'));
        }

        return redirect()->route('admin.sessions.index')->with('status', __('Session deleted.'));
    }

    private function savedMessage(CourseSession $session, string $prefix): string
    {
        if ($session->isOnPublicSite()) {
            return $prefix.' '.__('It is on the public site now.');
        }
        if ($session->starts_on->lt(today()) && $session->status !== SessionStatus::Cancelled) {
            return $prefix.' '.__('Past date: it is not on the public site, and it is listed under Past in Sessions. You can still add trainees and exams.');
        }

        return $prefix.' '.__('It is not on the public site.');
    }

    private function validated(Request $request, ?CourseSession $session = null): array
    {
        $languages = array_map(fn ($l) => $l->value, TrainingLanguage::offered());
        if ($session?->language && ! in_array($session->language->value, $languages, true)) {
            $languages[] = $session->language->value; // older rows taught in French stay editable
        }

        $data = $request->validate([
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->whereNull('deleted_at')],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'language' => ['required', Rule::in($languages)],
            'delivery_mode' => ['required', Rule::enum(DeliveryMode::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:80'],
            'pricing' => ['required', 'in:on_request,fixed'],
            'fee_amount' => ['nullable', 'required_if:pricing,fixed', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['required', Rule::in(self::CURRENCIES)],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:999'],
            'instructor_name' => ['nullable', 'string', 'max:255'],
            'is_public' => ['required', 'boolean'],
            'status' => [$session ? 'required' : 'nullable', Rule::enum(SessionStatus::class)],
            'reference' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('course_sessions', 'reference')->ignore($session)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [
            'fee_amount.required_if' => __('Enter the fee, or choose “Price on request”.'),
            'ends_on.after_or_equal' => __('The last day cannot be before the first day.'),
        ], [
            'course_id' => __('course'),
            'starts_on' => __('first day'),
            'ends_on' => __('last day'),
            'fee_amount' => __('fee'),
        ]);

        if ($data['pricing'] === 'on_request') {
            $data['fee_amount'] = null;
        }
        unset($data['pricing']);
        if (! $session) {
            unset($data['status']);
        }
        if (($data['ends_on'] ?? null) === $data['starts_on']) {
            $data['ends_on'] = null;
        }
        $data['reference'] = filled($data['reference'] ?? null) ? strtoupper($data['reference']) : null;

        return $data;
    }

    /** Values worth keeping in the audit log, all as plain strings. */
    private function auditValues(CourseSession $session): array
    {
        return [
            'course' => $session->course?->translation('en')->title,
            'starts_on' => $session->starts_on?->toDateString(),
            'ends_on' => $session->ends_on?->toDateString(),
            'start_time' => $session->start_time ? substr((string) $session->start_time, 0, 5) : null,
            'language' => $session->language?->value,
            'delivery_mode' => $session->delivery_mode?->value,
            'location' => $session->location,
            'city' => $session->city,
            'fee' => $session->fee_amount !== null ? $session->fee_amount.' '.$session->currency : 'on request',
            'capacity' => $session->capacity !== null ? (string) $session->capacity : null,
            'instructor' => $session->instructor_name,
            'visibility' => $session->is_public ? 'public' : 'private',
            'status' => $session->status?->value,
            'reference' => $session->reference,
            'notes' => $session->notes ? 'yes' : null,
        ];
    }

    /** Courses a session can belong to: everything but archived ones (plus the current one). */
    private function courseOptions(?int $keep = null)
    {
        return Course::with('translations')
            ->where(fn ($q) => $q->where('status', '!=', CourseStatus::Archived)->when($keep, fn ($w) => $w->orWhere('id', $keep)))
            ->ordered()
            ->get();
    }
}
