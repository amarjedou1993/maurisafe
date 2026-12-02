<?php

namespace App\Enums;

/** Languages courses are taught in (not the website languages, which are EN and AR). */
enum TrainingLanguage: string
{
    case French = 'fr';
    case English = 'en';
    case Arabic = 'ar';

    public function label(): string
    {
        return match ($this) {
            self::French => __('French'),
            self::English => __('English'),
            self::Arabic => __('Arabic'),
        };
    }
}
