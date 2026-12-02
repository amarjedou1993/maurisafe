<?php

namespace App\Support;

use App\Mail\NewPublicRequest;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Emails staff a copy of a new public request. A mail failure never loses the request. */
class PublicRequestMailer
{
    /** @param array<string, string|int|null> $lines */
    public static function send(string $subject, array $lines, ?string $replyTo = null): void
    {
        $to = config('maurisafe.notify_email');
        if (! $to) {
            return;
        }

        try {
            Mail::to($to)->send(new NewPublicRequest($subject, array_filter($lines, fn ($v) => $v !== null && $v !== ''), $replyTo));
        } catch (Throwable $e) {
            report($e);
        }
    }
}
