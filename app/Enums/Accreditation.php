<?php

namespace App\Enums;

/** Who awards the certificate. Drives the badge on course tables and cards. */
enum Accreditation: string
{
    case Highfield = 'highfield';
    case Maurisafe = 'maurisafe';

    public function label(): string
    {
        return match ($this) {
            self::Highfield => __('Highfield Accredited'),
            self::Maurisafe => __('Maurisafe Accredited'),
        };
    }

    /** Badge modifier class. */
    public function badge(): string
    {
        return match ($this) {
            self::Highfield => 'ms-badge--navy',
            self::Maurisafe => 'ms-badge--accent',
        };
    }
}
