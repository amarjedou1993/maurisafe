<?php

namespace App\Enums;

/**
 * What a reviewer concluded about a passed trainee's paper.
 * Stored as a string in review_comments.verdict.
 */
enum ReviewVerdict: string
{
    case Approved = 'approved';
    case Query = 'query';

    public function label(): string
    {
        return match ($this) {
            self::Approved => __('Approved'),
            self::Query => __('Query raised'),
        };
    }

    /** What choosing it means, for the review form. */
    public function help(): string
    {
        return match ($this) {
            self::Approved => __('The paper supports the pass. A comment is optional.'),
            self::Query => __('Something needs a second look. Say what, so the team can act.'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Approved => 'success',
            self::Query => 'warning',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Approved => 'check-circle',
            self::Query => 'alert',
        };
    }
}
