<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * One place to write audit_logs rows.
 *
 *   Audit::record('paper.viewed', $paper);
 *   Audit::record('result.changed', $attempt, ['result' => 'pending'], ['result' => 'pass']);
 *
 * Action names are "noun.verb" (or a bare verb for auth events), at most 40 characters.
 */
class Audit
{
    /** Keys whose values must never be written to the log. */
    private const REDACT = ['password', 'password_confirmation', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    public static function record(
        string $action,
        ?Model $subject = null,
        array $old = [],
        array $new = [],
        ?User $actor = null,
    ): AuditLog {
        $request = request();
        $actor ??= Auth::user();

        return AuditLog::create([
            'user_id' => $actor?->getKey(),
            'action' => Str::limit($action, 40, ''),
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => self::clean($old),
            'new_values' => self::clean($new),
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 500, '') : null,
            'created_at' => now(),
        ]);
    }

    private static function clean(array $values): ?array
    {
        if ($values === []) {
            return null;
        }

        foreach (self::REDACT as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[redacted]';
            }
        }

        return $values;
    }
}
