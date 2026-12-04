<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StaffRole;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ReviewerAssignment;
use App\Models\User;
use App\Support\Audit;
use App\Support\ListView;
use App\Support\StaffAccess;
use App\Support\TrustedDevices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Staff accounts (super admins only). Accounts are never deleted, only
 * disabled, so the audit trail always points at a real person.
 */
class StaffController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', Rule::enum(StaffRole::class)],
            'status' => ['nullable', 'in:active,pending,disabled'],
        ]);

        $list = ListView::from($request, [
            'default' => fn ($q, $dir) => $q->orderBy('is_active', $dir === 'asc' ? 'desc' : 'asc')
                ->orderByRaw("case role when 'super_admin' then 0 when 'admin' then 1 else 2 end ".$dir)->orderBy('name', $dir),
            'name' => 'name',
            'role' => fn ($q, $dir) => $q->orderByRaw("case role when 'super_admin' then 0 when 'admin' then 1 else 2 end ".$dir),
            'login' => fn ($q, $dir) => $q->orderByRaw('last_login_at is null')->orderBy('last_login_at', $dir),
        ], 'default');

        $staff = $list->paginate(User::query()
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($filters['status'] ?? null, fn ($q, $status) => match ($status) {
                'disabled' => $q->where('is_active', false),
                'pending' => $q->where('is_active', true)->whereNull('last_login_at'),
                default => $q->where('is_active', true)->whereNotNull('last_login_at'),
            })
        );

        $all = User::query()->get(['id', 'role', 'is_active', 'last_login_at']);
        $counts = [
            'all' => $all->count(),
            'active' => $all->filter(fn ($u) => $u->is_active && $u->last_login_at)->count(),
            'pending' => $all->filter(fn ($u) => $u->is_active && ! $u->last_login_at)->count(),
            'disabled' => $all->where('is_active', false)->count(),
        ];

        return view('admin.staff.index', compact('staff', 'list', 'filters', 'counts'));
    }

    public function create(): View
    {
        return view('admin.staff.create', [
            'member' => new User(['role' => StaffRole::Admin, 'locale' => 'en']),
            'courses' => Course::with('translations')->where('status', '!=', 'archived')->ordered()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $courseIds = collect($request->validate([
            'courses' => ['nullable', 'array'],
            'courses.*' => ['integer', 'exists:courses,id'],
        ])['courses'] ?? [])->map(fn ($id) => (int) $id)->unique();

        $member = User::create($data + [
            'password' => Str::random(64), // unusable until they choose their own
            'is_active' => true,
            'invited_by' => $request->user()->getKey(),
        ]);

        Audit::record('staff.created', $member, [], ['role' => $member->role->value, 'email' => $member->email, 'via' => 'back_office']);

        // A reviewer can be given their courses in the same step.
        if ($member->role === StaffRole::Reviewer) {
            foreach ($courseIds as $id) {
                $this->assign($member, $request->user(), courseId: $id);
            }
        }

        $link = StaffAccess::issueLink($member, 'invite');
        Audit::record('staff.invited', $member, [], ['emailed' => $link['sent']]);

        return redirect()->route('admin.staff.show', $member)->with('access_link', $link + ['kind' => 'invite']);
    }

    public function show(User $member): View
    {
        $activity = AuditLog::with('user')
            ->where(fn ($q) => $q->where('user_id', $member->getKey())
                ->orWhere(fn ($w) => $w->where('auditable_type', $member->getMorphClass())->where('auditable_id', $member->getKey())))
            ->latest('id')
            ->limit(12)
            ->get();

        $assignments = $member->reviewerAssignments()->with(['course.translations', 'session.course.translations', 'assigner'])->latest('id')->get();

        return view('admin.staff.show', [
            'member' => $member->load('inviter'),
            'assignments' => $assignments,
            'assignCourses' => Course::with('translations')->where('status', '!=', 'archived')->whereNotIn('id', $assignments->pluck('course_id')->filter())->ordered()->get(),
            'assignSessions' => CourseSession::with('course.translations')->whereHas('examSessions')->whereNotIn('id', $assignments->pluck('course_session_id')->filter())
                ->whereNotIn('course_id', $assignments->pluck('course_id')->filter())->orderByDesc('starts_on')->limit(200)->get(),
            'reviewStats' => [
                'reviews' => $member->reviewComments()->where('is_current', true)->count(),
                'queries' => $member->reviewComments()->where('is_current', true)->where('verdict', 'query')->count(),
                'last' => $member->reviewComments()->max('created_at'),
            ],
            'activity' => $activity,
            'protection' => StaffAccess::protectionReason(request()->user(), $member),
            'isSelf' => request()->user()->is($member),
            'rememberedDevices' => $member->trustedDevices()->valid()->count(),
        ]);
    }

    public function edit(User $member): View
    {
        return view('admin.staff.edit', [
            'member' => $member,
            'protection' => StaffAccess::protectionReason(request()->user(), $member),
        ]);
    }

    public function update(Request $request, User $member): RedirectResponse
    {
        $data = $this->validated($request, $member);
        $protection = StaffAccess::protectionReason($request->user(), $member);

        if ($protection !== null && $data['role'] !== $member->role->value) {
            return back()->withInput()->withErrors(['role' => $protection]);
        }

        $old = $member->only(array_keys($data));
        $old['role'] = $member->role->value;
        $member->fill($data);
        $changes = $member->getDirty();
        $member->save();

        if ($changes !== []) {
            if (array_key_exists('role', $changes)) {
                // A new role means new permissions: start fresh sessions.
                StaffAccess::signOutEverywhere($member);
            }
            Audit::record('staff.updated', $member, array_intersect_key($old, $changes), array_map(
                fn ($v) => $v instanceof StaffRole ? $v->value : $v, $changes,
            ));
        }

        return redirect()->route('admin.staff.show', $member)->with('status', $changes === []
            ? __('Nothing to change.')
            : __('Changes to :name saved.', ['name' => $member->name]));
    }

    public function deactivate(Request $request, User $member): RedirectResponse
    {
        if ($reason = StaffAccess::protectionReason($request->user(), $member)) {
            return back()->withErrors(['action' => $reason]);
        }

        $member->forceFill(['is_active' => false])->save();
        StaffAccess::signOutEverywhere($member);
        TrustedDevices::forgetAll($member);
        Audit::record('staff.deactivated', $member, ['is_active' => true], ['is_active' => false]);

        return back()->with('status', __(':name can no longer sign in. Their history is kept.', ['name' => $member->name]));
    }

    public function reactivate(User $member): RedirectResponse
    {
        $member->forceFill(['is_active' => true, 'failed_login_attempts' => 0, 'locked_until' => null])->save();
        Audit::record('staff.reactivated', $member, ['is_active' => false], ['is_active' => true]);

        return back()->with('status', __(':name can sign in again.', ['name' => $member->name]));
    }

    public function resetPassword(Request $request, User $member): RedirectResponse
    {
        if ($request->user()->is($member)) {
            return back()->withErrors(['action' => __('Change your own password under Account security.')]);
        }

        StaffAccess::scramblePassword($member);
        $link = StaffAccess::issueLink($member, $member->last_login_at ? 'reset' : 'invite');
        Audit::record('staff.password_reset', $member, [], ['emailed' => $link['sent']]);

        return back()->with('access_link', $link + ['kind' => 'reset']);
    }

    public function resendInvite(User $member): RedirectResponse
    {
        $link = StaffAccess::issueLink($member, 'invite');
        Audit::record('staff.invited', $member, [], ['emailed' => $link['sent'], 'resent' => true]);

        return back()->with('access_link', $link + ['kind' => 'invite']);
    }

    /** For a lost phone or laptop: every remembered browser asks for an emailed code again. */
    public function forgetDevices(Request $request, User $member): RedirectResponse
    {
        if ($request->user()->is($member)) {
            return back()->withErrors(['action' => __('Forget your own devices under Account security.')]);
        }

        $count = TrustedDevices::forgetAll($member);
        StaffAccess::signOutEverywhere($member);
        Audit::record('staff.devices_forgotten', $member, [], ['devices' => $count]);

        return back()->with('status', __(':name is signed out everywhere and will need an emailed code on every device.', ['name' => $member->name]));
    }

    public function unlock(User $member): RedirectResponse
    {
        $member->forceFill(['failed_login_attempts' => 0, 'locked_until' => null])->save();
        Audit::record('staff.unlocked', $member);

        return back()->with('status', __(':name can try to sign in again now.', ['name' => $member->name]));
    }

    /** Give a reviewer a course (every session of it) or one session. */
    public function addAssignment(Request $request, User $member): RedirectResponse
    {
        if ($member->role !== StaffRole::Reviewer) {
            return back()->withErrors(['assignment' => __('Only reviewers are given courses to review.')]);
        }

        $data = $request->validate([
            'target' => ['required', 'regex:/^(course|session):\d+$/'],
        ], ['target.required' => __('Choose a course or a session.'), 'target.regex' => __('Choose a course or a session.')]);
        [$kind, $id] = explode(':', $data['target']);

        $exists = $kind === 'course' ? Course::whereKey($id)->exists() : CourseSession::whereKey($id)->exists();
        if (! $exists) {
            return back()->withErrors(['assignment' => __('Choose a course or a session.')]);
        }

        $assignment = $this->assign($member, $request->user(), courseId: $kind === 'course' ? (int) $id : null, sessionId: $kind === 'session' ? (int) $id : null);
        if ($assignment === null) {
            return back()->with('status', __('Nothing to change.'));
        }

        return back()->with('status', __(':name can now review :what.', [
            'name' => Str::before($member->name, ' '),
            'what' => $assignment->isWholeCourse() ? $assignment->course->title() : $assignment->session->course?->title().' · '.$assignment->session->dateLabel(),
        ]));
    }

    public function removeAssignment(User $member, ReviewerAssignment $assignment): RedirectResponse
    {
        abort_unless($assignment->user_id === $member->id, 404);

        $assignment->delete();
        Audit::record('reviewer.unassigned', $member, ['course' => $assignment->course_id, 'session' => $assignment->course_session_id], []);

        return back()->with('status', __('Removed. Their reviews already saved are kept.'));
    }

    /** Creates an assignment unless the reviewer already has it. Returns null when nothing changed. */
    private function assign(User $member, User $by, ?int $courseId = null, ?int $sessionId = null): ?ReviewerAssignment
    {
        // MySQL lets duplicate rows through a unique index when a column is NULL, so check here.
        $already = ReviewerAssignment::where('user_id', $member->id)
            ->where('course_id', $courseId)->where('course_session_id', $sessionId)->exists();
        if ($already) {
            return null;
        }

        $assignment = ReviewerAssignment::create([
            'user_id' => $member->id,
            'course_id' => $courseId,
            'course_session_id' => $sessionId,
            'assigned_by' => $by->id,
        ]);
        Audit::record('reviewer.assigned', $member, [], array_filter(['course' => $courseId, 'session' => $sessionId]));

        return $assignment->load(['course.translations', 'session.course.translations']);
    }

    /** @return array{name: string, email: string, role: string, locale: string} */
    private function validated(Request $request, ?User $member = null): array
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($member)],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'locale' => ['required', Rule::in(array_keys(config('maurisafe.locales')))],
        ], [], [
            'name' => __('full name'),
            'email' => __('email'),
            'role' => __('role'),
            'locale' => __('language'),
        ]);

        $data['name'] = trim($data['name']);

        return $data;
    }
}
