<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RegistrationStatus;
use App\Enums\RequestType;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Registration;
use App\Support\Audit;
use App\Support\ListView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** "Reserve a seat" requests from the public site: follow up, set a status, keep notes. */
class RegistrationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(RegistrationStatus::class)],
            'type' => ['nullable', Rule::enum(RequestType::class)],
            'course' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $list = ListView::from($request, [
            'received' => 'created_at',
            'name' => 'full_name',
            'people' => 'participants',
            'status' => fn ($q, $dir) => $q->orderByRaw("case status when 'new' then 0 when 'contacted' then 1 when 'enrolled' then 2 else 3 end ".$dir),
        ], 'received', 'desc');

        $base = fn () => Registration::query()
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('request_type', $type))
            ->when($filters['course'] ?? null, fn ($q, $id) => $q->where('course_id', $id))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('company', 'like', $like)
                    ->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like));
            });

        $requests = $list->paginate($base()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->with(['course' => fn ($q) => $q->withTrashed()->with('translations'), 'session'])
            ->withCount('notes'));

        $byStatus = $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.registrations.index', [
            'requests' => $requests,
            'list' => $list,
            'filters' => $filters,
            'counts' => ['' => $byStatus->sum()] + collect(RegistrationStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)])->all(),
            'courses' => Course::with('translations')->ordered()->get(),
        ]);
    }

    public function show(Registration $registration): View
    {
        $registration->load(['course' => fn ($q) => $q->withTrashed()->with('translations'), 'notes.user', 'handler']);
        $session = $registration->session()->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')->first();

        return view('admin.registrations.show', [
            'registration' => $registration,
            'session' => $session,
            'history' => AuditLog::with('user')->where('auditable_type', $registration->getMorphClass())
                ->where('auditable_id', $registration->getKey())->latest('id')->limit(10)->get(),
            'others' => Registration::where('id', '!=', $registration->id)
                ->where(fn ($q) => $q->where('phone', $registration->phone)
                    ->when($registration->email, fn ($w, $email) => $w->orWhere('email', $email)))
                ->with(['course.translations'])->latest('id')->limit(5)->get(),
        ]);
    }

    public function updateStatus(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(RegistrationStatus::class)]]);
        $new = RegistrationStatus::from($data['status']);
        $old = $registration->status;

        if ($old === $new) {
            return back()->with('status', __('Nothing to change.'));
        }

        $registration->forceFill([
            'status' => $new,
            'handled_by' => $request->user()->getKey(),
            'handled_at' => now(),
        ])->save();
        Audit::record('registration.status_changed', $registration, ['status' => $old?->value], ['status' => $new->value]);

        return back()->with('status', __('Marked as “:status”.', ['status' => $new->label()]));
    }

    public function addNote(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], [], ['body' => __('note')]);

        $note = $registration->notes()->create(['user_id' => $request->user()->getKey(), 'body' => trim($data['body'])]);
        Audit::record('registration.note_added', $registration, [], ['note' => $note->id]);

        return redirect(route('admin.registrations.show', $registration).'#notes')->with('status', __('Note added.'));
    }
}
