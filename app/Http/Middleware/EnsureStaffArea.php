<?php

namespace App\Http\Middleware;

use App\Support\Audit;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards a back-office area by role:  ->middleware('staff.area:admin')  or  'staff.area:review'.
 * Refusals are written to the audit log.
 */
class EnsureStaffArea
{
    public function handle(Request $request, Closure $next, string $area): Response
    {
        $role = $request->user()?->role;

        $allowed = match ($area) {
            'admin' => $role?->canAccessAdmin() ?? false,
            'review' => $role?->canAccessReview() ?? false,
            default => false,
        };

        if (! $allowed) {
            Audit::record('access_denied', null, [], ['area' => $area, 'path' => '/'.$request->path()]);
            abort(403);
        }

        return $next($request);
    }
}
