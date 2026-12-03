<?php

namespace App\Http\Controllers\Admin;

use App\Enums\MessageStatus;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\ContactMessage;
use App\Support\Audit;
use App\Support\ListView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Messages from the public contact form. Opening an unread message marks it as read. */
class MessageController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(MessageStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $list = ListView::from($request, [
            'received' => 'created_at',
            'name' => 'name',
            'subject' => 'subject',
            'status' => fn ($q, $dir) => $q->orderByRaw("case status when 'new' then 0 when 'read' then 1 else 2 end ".$dir),
        ], 'received', 'desc');

        $base = fn () => ContactMessage::query()
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('company', 'like', $like)
                    ->orWhere('subject', 'like', $like)->orWhere('message', 'like', $like)
                    ->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like));
            });

        $byStatus = $base()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.messages.index', [
            'messages' => $list->paginate($base()->when($filters['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                ->withCount('notes')),
            'list' => $list,
            'filters' => $filters,
            'counts' => ['' => $byStatus->sum()] + collect(MessageStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($byStatus[$s->value] ?? 0)])->all(),
        ]);
    }

    public function show(Request $request, ContactMessage $message): View
    {
        if ($message->status === MessageStatus::New) {
            $message->forceFill(['status' => MessageStatus::Read, 'handled_by' => $request->user()->getKey(), 'handled_at' => now()])->save();
            Audit::record('message.status_changed', $message, ['status' => 'new'], ['status' => 'read', 'via' => 'opened']);
        }

        $message->load(['notes.user', 'handler']);

        return view('admin.messages.show', [
            'item' => $message,
            'history' => AuditLog::with('user')->where('auditable_type', $message->getMorphClass())
                ->where('auditable_id', $message->getKey())->latest('id')->limit(10)->get(),
        ]);
    }

    public function updateStatus(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', Rule::enum(MessageStatus::class)]]);
        $new = MessageStatus::from($data['status']);
        $old = $message->status;

        if ($old === $new) {
            return back()->with('status', __('Nothing to change.'));
        }

        $message->forceFill(['status' => $new, 'handled_by' => $request->user()->getKey(), 'handled_at' => now()])->save();
        Audit::record('message.status_changed', $message, ['status' => $old?->value], ['status' => $new->value]);

        // "Mark as unread" goes back to the list, or opening it again would mark it read.
        if ($new === MessageStatus::New) {
            return redirect()->route('admin.messages.index')->with('status', __('Marked as unread.'));
        }

        return back()->with('status', __('Marked as “:status”.', ['status' => $new->label()]));
    }

    public function addNote(Request $request, ContactMessage $message): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']], [], ['body' => __('note')]);

        $note = $message->notes()->create(['user_id' => $request->user()->getKey(), 'body' => trim($data['body'])]);
        Audit::record('message.note_added', $message, [], ['note' => $note->id]);

        return redirect(route('admin.messages.show', $message).'#notes')->with('status', __('Note added.'));
    }
}
