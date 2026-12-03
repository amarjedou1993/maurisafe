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

    /** Several requests at once ("Mark 3 as Contacted"), with an Undo on the toast. */
    public function bulkStatus(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:100'],
            'ids.*' => ['integer'],
            'status' => ['required', Rule::enum(RegistrationStatus::class)],
        ], ['ids.required' => __('Tick at least one request first.')]);
        $new = RegistrationStatus::from($data['status']);

        $before = [];
        Registration::whereIn('id', $data['ids'])->where('status', '!=', $new->value)->get()
            ->each(function (Registration $registration) use ($new, $request, &$before) {
                $before[$registration->id] = $registration->status?->value;
                $registration->forceFill(['status' => $new, 'handled_by' => $request->user()->getKey(), 'handled_at' => now()])->save();
                Audit::record('registration.status_changed', $registration, ['status' => $before[$registration->id]], ['status' => $new->value]);
            });

        if ($before === []) {
            return back()->with('status', __('Nothing to change.'));
        }

        return back()
            ->with('status', trans_choice('{1} 1 request marked as “:status”.|[2,*] :count requests marked as “:status”.', count($before), ['status' => $new->label()]))
            ->with('undo', ['url' => route('admin.registrations.bulk-undo'), 'token' => $this->rememberUndo($request, $before)]);
    }

    /** Puts back the statuses a bulk change replaced, once. */
    public function bulkUndo(Request $request): RedirectResponse
    {
        $token = (string) $request->input('token');
        $before = $request->session()->pull('registrations.undo.'.$token);
        if (! is_array($before)) {
            return back()->with('error', __('That change can no longer be undone.'));
        }

        Registration::whereIn('id', array_keys($before))->get()->each(function (Registration $registration) use ($before, $request) {
            $old = $registration->status?->value;
            $registration->forceFill(['status' => $before[$registration->id], 'handled_by' => $request->user()->getKey(), 'handled_at' => now()])->save();
            Audit::record('registration.status_changed', $registration, ['status' => $old], ['status' => $before[$registration->id]]);
        });

        return back()->with('status', __('Change undone.'));
    }

    /** @param  array<int, string|null>  $before */
    private function rememberUndo(Request $request, array $before): string
    {
        $token = bin2hex(random_bytes(8));
        $request->session()->put('registrations.undo', [$token => $before]);

        return $token;
    }

    public function addNote(Request $request, Registration $registration): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], [], ['body' => __('note')]);

        $note = $registration->notes()->create(['user_id' => $request->user()->getKey(), 'body' => trim($data['body'])]);
        Audit::record('registration.note_added', $registration, [], ['note' => $note->id]);

        return redirect(route('admin.registrations.show', $registration).'#notes')->with('status', __('Note added.'));
    }
}
