<?php

namespace App\Enums;

/** Where a trainee's exam attempt stands. A distinction is a pass with exam_attempts.with_distinction. */
enum ExamResult: string
{
    case Pending = 'pending';
    case Pass = 'pass';
    case Fail = 'fail';
    case Absent = 'absent';

    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Not marked'),
            self::Pass => __('Pass'),
            self::Fail => __('Fail'),
            self::Absent => __('Absent'),
        };
    }

    /** Status dot colour (ms-status--*). */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Pass => 'success',
            self::Fail => 'danger',
            self::Absent => 'neutral',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'clock',
            self::Pass => 'check-circle',
            self::Fail => 'x-circle',
            self::Absent => 'eye-off',
        };
    }

    public function isMarked(): bool
    {
        return $this !== self::Pending;
    }
}
