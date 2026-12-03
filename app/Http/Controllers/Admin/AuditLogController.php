<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use App\Support\AuditAction;
use App\Support\ListView;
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
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'ip' => ['nullable', 'string', 'max:45'],
        ]);

        $list = ListView::from($request, ['time' => 'id'], 'time', 'desc');

        $logs = $list->paginate(AuditLog::with('user')
            ->when($filters['action'] ?? null, fn ($q, $action) => $q->where('action', $action))
            ->when($filters['user'] ?? null, fn ($q, $user) => $q->where('user_id', $user))
            ->when($filters['from'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($filters['to'] ?? null, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($filters['ip'] ?? null, fn ($q, $ip) => $q->where('ip_address', 'like', $ip.'%')));

        return view('admin.audit-log', [
            'logs' => $logs,
            'list' => $list,
            'actions' => AuditAction::labels(AuditLog::query()->distinct()->pluck('action')),
            'staff' => User::orderBy('name')->get(['id', 'name', 'role']),
            'filters' => $filters,
        ]);
    }
}
