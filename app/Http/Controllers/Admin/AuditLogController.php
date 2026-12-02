<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditAction;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Read-only view of the audit trail (super admins only). */
class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:40'],
            'user' => ['nullable', 'integer'],
        ]);

        $logs = AuditLog::with('user')
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['user'] ?? null, fn ($q, $user) => $q->where('user_id', $user))
            ->latest('id')
            ->paginate(50)
            ->withQueryString();

        return view('admin.audit-log', [
            'logs' => $logs,
            'actions' => AuditAction::labels(AuditLog::query()->distinct()->pluck('action')),
            'staff' => User::orderBy('name')->get(['id', 'name', 'role']),
            'filters' => $filters,
        ]);
    }
}
