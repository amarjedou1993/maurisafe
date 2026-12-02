<?php

namespace App\Enums;

/** Languages courses are taught in (not the website languages, which are EN and AR). */
enum TrainingLanguage: string
{
    case French = 'fr';
    case English = 'en';
    case Arabic = 'ar';

    /**
     * Languages offered to the public: Arabic and English (client copy, Dec 2026).
     * French stays as a case only so older rows still load.
     *
     * @return list<self>
     */
    public static function offered(): array
    {
        return [self::Arabic, self::English];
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
