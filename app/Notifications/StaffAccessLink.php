<?php

namespace App\Notifications;

use App\Support\StaffAccess;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** "Choose your password" email: a new staff account, or a password reset by a super admin. */
class StaffAccessLink extends Notification
{
    /** @param 'invite'|'reset' $kind */
    public function __construct(public string $url, public string $kind) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $locale = $notifiable->locale ?? config('app.locale');
        $days = StaffAccess::linkDays();

        return (new MailMessage)
            ->subject($this->kind === 'invite'
                ? __('Your Maurisafe staff account', [], $locale)
                : __('Choose a new Maurisafe password', [], $locale))
            ->greeting(__('Hello :name,', ['name' => $notifiable->name], $locale))
            ->line($this->kind === 'invite'
                ? __('A Maurisafe staff account has been created for you as :role.', ['role' => $notifiable->role->label()], $locale)
                : __('A super admin has reset the password on your Maurisafe staff account.', [], $locale))
            ->line(__('Use the button below to choose your password. The link works once and expires in :days days.', ['days' => $days], $locale))
            ->action(__('Choose my password', [], $locale), $this->url)
            ->line(__('After that, each new sign-in asks for a 6-digit code that we send to this email address.', [], $locale))
            ->line(__('If you did not expect this email, ignore it and tell your Maurisafe contact.', [], $locale));
    }
}
