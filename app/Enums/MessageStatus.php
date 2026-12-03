<?php

namespace App\Enums;

/** Where a contact form message stands. */
enum MessageStatus: string
{
    case New = 'new';
    case Read = 'read';
    case Answered = 'answered';

    public function label(): string
    {
        return match ($this) {
            self::New => __('Unread'),
            self::Read => __('Read'),
            self::Answered => __('Answered'),
        };
    }

    public function help(): string
    {
        return match ($this) {
            self::New => __('Nobody has opened it yet.'),
            self::Read => __('Opened, but no answer sent yet.'),
            self::Answered => __('We answered by phone, WhatsApp or email.'),
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::New => 'warning',
            self::Read => 'info',
            self::Answered => 'success',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::New => 'mail',
            self::Read => 'eye',
            self::Answered => 'check-circle',
        };
    }
}
