<?php

namespace App\Enums;

/** Languages courses are taught in (not the website languages, which are EN and AR). */
enum TrainingLanguage: string
{
    case French = 'fr';
    case English = 'en';
    case Arabic = 'ar';

    /**
     * Languages offered to the public: Arabic, French and English (client, 13 Dec 2026).
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return [self::Arabic, self::French, self::English];
    }

    public function label(): string
    {
        return match ($this) {
            self::French => __('French'),
            self::English => __('English'),
            self::Arabic => __('Arabic'),
        };
    }
}
