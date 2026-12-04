<?php

namespace App\Models;

use App\Enums\StaffRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A staff account: super admin, admin or reviewer. Trainees never log in.
 *
 * @property StaffRole $role
 */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'locale', 'is_active', 'invited_by'];

    protected $hidden = ['password', 'remember_token', 'login_code_hash'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => StaffRole::class,
            'is_active' => 'boolean',
            'login_code_expires_at' => 'datetime',
            'login_code_sent_at' => 'datetime',
            'locked_until' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    /** The super admin who created this account from the back office. */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(self::class, 'invited_by');
    }

    /** Courses and sessions a reviewer may see. */
    public function reviewerAssignments(): HasMany
    {
        return $this->hasMany(ReviewerAssignment::class);
    }

    /** Browsers where this person ticked "Remember this device". */
    public function trustedDevices(): HasMany
    {
        return $this->hasMany(TrustedDevice::class);
    }

    /** Every version of every review this reviewer wrote. */
    public function reviewComments(): HasMany
    {
        return $this->hasMany(ReviewComment::class, 'reviewer_id');
    }

    /**
     * Where the account stands, for the Staff accounts screen:
     * disabled, locked, pending (has never signed in yet) or active.
     */
    public function staffStatus(): string
    {
        return match (true) {
            ! $this->is_active => 'disabled',
            $this->isLocked() => 'locked',
            $this->last_login_at === null => 'pending',
            default => 'active',
        };
    }

    // ── Roles ───────────────────────────────────────────────

    public function hasRole(StaffRole|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $role = $role instanceof StaffRole ? $role : StaffRole::tryFrom($role);
            if ($role !== null && $this->role === $role) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === StaffRole::SuperAdmin;
    }

    public function homeRoute(): string
    {
        return $this->role->homeRoute();
    }

    /** The first word of the person's name, for greetings ("Good morning, Aicha"). */
    public function firstName(): string
    {
        $parts = preg_split('/\s+/u', trim((string) $this->name)) ?: [];

        return $parts[0] ?? '';
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/u', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '', 0, 1);
        $last = count($parts) > 1 ? mb_substr(end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    // ── Lockout ─────────────────────────────────────────────

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    /** Minutes until the lock lifts, rounded up (0 when not locked). */
    public function lockMinutesRemaining(): int
    {
        return $this->isLocked() ? (int) ceil(now()->diffInSeconds($this->locked_until) / 60) : 0;
    }

    /**
     * Count one wrong password or code. Returns true when this attempt locked the account.
     */
    public function registerFailedAttempt(): bool
    {
        $attempts = $this->failed_login_attempts + 1;
        $max = config('maurisafe.auth.max_attempts');

        if ($attempts >= $max) {
            $this->forceFill([
                'failed_login_attempts' => 0,
                'locked_until' => now()->addMinutes(config('maurisafe.auth.lockout_minutes')),
            ])->save();

            return true;
        }

        $this->forceFill(['failed_login_attempts' => $attempts])->save();

        return false;
    }

    public function recordSuccessfulLogin(?string $ip): void
    {
        $this->forceFill([
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => now(),
            'last_login_ip' => $ip,
        ])->save();
    }
}
