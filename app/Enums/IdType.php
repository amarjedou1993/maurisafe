<?php

namespace App\Enums;

/** The identity document a trainee is recorded with. */
enum IdType: string
{
    case NationalId = 'national_id';
    case Passport = 'passport';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::NationalId => __('National ID'),
            self::Passport => __('Passport'),
            self::Other => __('Other document'),
        };
    }
}
