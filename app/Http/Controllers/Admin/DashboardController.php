<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageStatus;
use App\Enums\RegistrationStatus;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\Registration;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Support\AuditAction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Back office home: what needs attention today.
 * Numbers are live; each tile and list links to its own screen.
 */
class DashboardController extends Controller
{
    /** Days shown in the small trend lines on the number tiles. */
    private const TREND_DAYS = 14;

    public function __invoke(): View
    {
        $user = auth()->user();
        $today = CarbonImmutable::today();
        $weekAgo = $today->subDays(7);

        $upcoming = CourseSession::with('course.translations')
            ->withSum(['registrations as requested_seats' => fn ($q) => $q->where('status', '!=', 'declined')], 'participants')
            ->where('status', SessionStatus::Scheduled)
            ->whereDate('starts_on', '>=', $today)
            ->orderBy('starts_on')
            ->limit(5)
            ->get();

        $sessionsNext30 = CourseSession::where('status', SessionStatus::Scheduled)
            ->whereDate('starts_on', '>=', $today)
            ->whereDate('starts_on', '<=', $today->addDays(30))
            ->count();

        $newRegistrations = Registration::where('status', 'new')->count();
        $newMessages = ContactMessage::where('status', 'new')->count();
        $published = Course::published()->count();

        $kpis = [
            [
                'label' => __('Sessions, next 30 days'),
                'value' => $sessionsNext30,
                'icon' => 'calendar',
                'tone' => 'ink',
                'foot' => $upcoming->first()
                    ? __('Next: :date', ['date' => $upcoming->first()->starts_on->locale(app()->getLocale())->translatedFormat('j M')])
                    : __('Nothing scheduled'),
            ],
            [
                'label' => __('New registration requests'),
                'value' => $newRegistrations,
                'icon' => 'inbox',
                'tone' => 'accent',
                'foot' => trans_choice('{0} None this week|{1} 1 this week|[2,*] :count this week', Registration::where('created_at', '>=', $weekAgo)->count()),
                'trend' => $this->trend(Registration::query(), $today),
            ],
            [
                'label' => __('Unread messages'),
                'value' => $newMessages,
                'icon' => 'mail',
                'tone' => 'info',
                'foot' => trans_choice('{0} None this week|{1} 1 this week|[2,*] :count this week', ContactMessage::where('created_at', '>=', $weekAgo)->count()),
                'trend' => $this->trend(ContactMessage::query(), $today),
            ],
            [
                'label' => __('Published courses'),
                'value' => $published,
                'icon' => 'book',
                'tone' => 'success',
                'foot' => trans_choice('{0} No drafts|{1} 1 draft|[2,*] :count drafts', Course::where('status', 'draft')->count()),
            ],
        ];

        $canAudit = $user->can('view-audit-log');

        // Super admins see everyone's activity; admins see their own.
        $activity = AuditLog::with('user')
            ->when(! $canAudit, fn ($q) => $q->where('user_id', $user->id))
            ->latest('id')
            ->limit(7)
            ->get();

        $security = null;
        if ($canAudit) {
            $active = User::where('is_active', true)->get();
            $security = [
                'active' => $active->count(),
                'signed_in' => $active->whereNotNull('last_login_at')->count(),
                'devices' => TrustedDevice::valid()->whereIn('user_id', $active->modelKeys())->count(),
                'locked' => $active->filter->isLocked()->count(),
                'failed' => AuditLog::whereIn('action', ['login_failed', 'login_blocked', 'account_locked'])
                    ->where('created_at', '>=', now()->subDay())
                    ->count(),
            ];
        }

        return view('admin.dashboard', [
            'kpis' => $kpis,
            'upcoming' => $upcoming,
            'inbox' => $this->inbox(),
            'newInbox' => $newRegistrations + $newMessages,
            'activity' => $activity,
            'targets' => AuditAction::targetNames($activity),
            'subjects' => AuditAction::subjects($activity),
            'canAudit' => $canAudit,
            'security' => $security,
        ]);
    }

    /** Rows per day for the last TREND_DAYS days, oldest first. */
    private function trend($query, CarbonImmutable $today): array
    {
        $from = $today->subDays(self::TREND_DAYS - 1);
        $perDay = $query->where('created_at', '>=', $from)
            ->get(['created_at'])
            ->countBy(fn ($row) => $row->created_at->toDateString());

        $out = [];
        for ($d = $from; $d->lte($today); $d = $d->addDay()) {
            $out[] = $perDay[$d->toDateString()] ?? 0;
        }

        return $out;
    }

    /** Latest registration requests and contact messages, newest first. */
    private function inbox(): Collection
    {
        $registrations = Registration::with('course.translations')->latest('id')->limit(6)->get()
            ->map(fn (Registration $r) => [
                'kind' => 'registration',
                'url' => route('admin.registrations.show', $r),
                'name' => $r->full_name,
                'company' => $r->company,
                'subject' => $r->course?->title() ?? __('Any course'),
                'detail' => trans_choice('{1} 1 person|[2,*] :count people', max(1, (int) $r->participants)),
                'private' => $r->request_type?->value === 'private_session',
                'new' => $r->status === RegistrationStatus::New,
                'at' => $r->created_at,
            ]);

        $messages = ContactMessage::latest('id')->limit(6)->get()
            ->map(fn (ContactMessage $m) => [
                'kind' => 'message',
                'url' => route('admin.messages.show', $m),
                'name' => $m->name,
                'company' => $m->company,
                'subject' => $m->subject ?: Str::limit($m->message, 60),
                'detail' => null,
                'private' => false,
                'new' => $m->status === MessageStatus::New,
                'at' => $m->created_at,
            ]);

        return $registrations->concat($messages)->sortByDesc('at')->take(6)->values();
    }
}
