<?php

namespace App\Enums;

/** A trainee's place on a session's list. */
enum EnrollmentStatus: string
{
    case Enrolled = 'enrolled';
    case Attended = 'attended';
    case NoShow = 'no_show';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Enrolled => __('Enrolled'),
            self::Attended => __('Attended'),
            self::NoShow => __('Did not come'),
            self::Cancelled => __('Cancelled'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Enrolled => 'info',
            self::Attended => 'success',
            self::NoShow => 'warning',
            self::Cancelled => 'neutral',
        };
    }

    /** Still expected in the room, so they sit the session's exams. */
    public function sitsExams(): bool
    {
        return in_array($this, [self::Enrolled, self::Attended], true);
    }
}
