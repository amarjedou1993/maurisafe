<?php

namespace App\Models;

use App\Enums\StaffRole;
use App\Support\Totp;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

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

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => StaffRole::class,
            'is_active' => 'boolean',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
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

    /** Every version of every review this reviewer wrote. */
    public function reviewComments(): HasMany
    {
        return $this->hasMany(ReviewComment::class, 'reviewer_id');
    }

    /**
     * Where the account stands, for the Staff accounts screen:
     * disabled, locked, pending (has not finished first sign-in) or active.
     */
    public function staffStatus(): string
    {
        return match (true) {
            ! $this->is_active => 'disabled',
            $this->isLocked() => 'locked',
            ! $this->hasTwoFactorEnabled() => 'pending',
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

    // ── Two-factor authentication ───────────────────────────

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    /**
     * Check an authenticator code. A code that has already been used is
     * refused, so a code seen over someone's shoulder cannot be replayed.
     */
    public function verifyTwoFactorCode(string $code): bool
    {
        if (! $this->hasTwoFactorEnabled()) {
            return false;
        }

        $step = app(Totp::class)->verify($this->two_factor_secret, $code);
        if ($step === null) {
            return false;
        }

        // add() only succeeds when the key is new: one use per user per time step.
        return Cache::add("totp-used:{$this->getKey()}:{$step}", true, now()->addMinutes(3));
    }

    /** Use (and burn) a one-time recovery code. */
    public function useRecoveryCode(string $code): bool
    {
        $hash = self::hashRecoveryCode($code);
        $codes = $this->two_factor_recovery_codes ?? [];

        foreach ($codes as $index => $stored) {
            if (hash_equals($stored, $hash)) {
                unset($codes[$index]);
                $this->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function recoveryCodesLeft(): int
    {
        return count($this->two_factor_recovery_codes ?? []);
    }

    /**
     * Make a new set of recovery codes. Only hashes are stored, so the
     * plain codes returned here are shown to the person once and never again.
     *
     * @return list<string>
     */
    public function replaceRecoveryCodes(): array
    {
        $plain = [];
        for ($i = 0; $i < config('maurisafe.auth.recovery_codes'); $i++) {
            $plain[] = Str::upper(Str::random(5).'-'.Str::random(5));
        }

        $this->forceFill([
            'two_factor_recovery_codes' => array_map(self::hashRecoveryCode(...), $plain),
        ])->save();

        return $plain;
    }

    public function enableTwoFactor(string $secret): void
    {
        $this->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_confirmed_at' => now(),
        ])->save();
    }

    public static function hashRecoveryCode(string $code): string
    {
        return hash('sha256', Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? ''));
    }
}
