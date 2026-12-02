<?php

namespace App\Enums;

/** Where a session takes place. */
enum DeliveryMode: string
{
    case InPerson = 'in_person';
    case OnSite = 'on_site';
    case Online = 'online';

    public function label(): string
    {
        return match ($this) {
            self::InPerson => __('At our training centre'),
            self::OnSite => __('At the client’s site'),
            self::Online => __('Online'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::InPerson => 'building',
            self::OnSite => 'hard-hat',
            self::Online => 'globe',
        };
    }
}
