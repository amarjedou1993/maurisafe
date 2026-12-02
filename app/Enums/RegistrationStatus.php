<?php

namespace App\Enums;

/** Where a "Reserve a seat" request stands. */
enum RegistrationStatus: string
{
    case New = 'new';
    case Contacted = 'contacted';
    case Enrolled = 'enrolled';
    case Declined = 'declined';

    public function label(): string
    {
        return match ($this) {
            self::New => __('New'),
            self::Contacted => __('Contacted'),
            self::Enrolled => __('Enrolled'),
            self::Declined => __('Declined'),
        };
    }

    /** One line on what the status means, shown next to the choice. */
    public function help(): string
    {
        return match ($this) {
            self::New => __('Nobody has called them yet.'),
            self::Contacted => __('We spoke or wrote to them. Waiting on their answer.'),
            self::Enrolled => __('Confirmed. Their seats count against the session.'),
            self::Declined => __('Not going ahead. Their seats are freed.'),
        };
    }

    /** Status dot colour (ms-status--*). */
    public function tone(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Contacted => 'info',
            self::Enrolled => 'success',
            self::Declined => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => 'inbox',
            self::Contacted => 'phone',
            self::Enrolled => 'check-circle',
            self::Declined => 'x-circle',
        };
    }
}
