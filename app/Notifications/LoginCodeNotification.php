<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The 6-digit sign-in code, in the staff member's language. */
class LoginCodeNotification extends Notification
{
    public function __construct(public string $code, public int $minutes) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__(':code is your Maurisafe sign-in code', ['code' => $this->code]))
            ->markdown('mail.login-code', [
                'name' => $notifiable->firstName(),
                'code' => $this->code,
                'minutes' => $this->minutes,
            ]);
    }
}
