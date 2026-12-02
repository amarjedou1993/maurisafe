<?php

namespace App\Enums;

/**
 * Staff roles. Trainees never log in, so every account is one of these.
 * Stored as a string in users.role, so adding a role needs no migration.
 */
enum StaffRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Reviewer = 'reviewer';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => __('Super admin'),
            self::Admin => __('Admin'),
            self::Reviewer => __('Reviewer'),
        };
    }

    /** May open the back office at /admin. */
    public function canAccessAdmin(): bool
    {
        return $this === self::SuperAdmin || $this === self::Admin;
    }

    /** May open the reviewer portal at /review. */
    public function canAccessReview(): bool
    {
        return $this === self::SuperAdmin || $this === self::Reviewer;
    }

    /** Where a member of this role lands after signing in. */
    public function homeRoute(): string
    {
        return $this === self::Reviewer ? 'review.dashboard' : 'admin.dashboard';
    }

    /** @return array<string, string> value => label */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
