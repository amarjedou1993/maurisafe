<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends one plain test email, to check the MAIL_* settings in .env before anyone
 * waits for a sign-in code.   php artisan maurisafe:mail-test you@example.com
 */
class MailTest extends Command
{
    protected $signature = 'maurisafe:mail-test {to : Address to send the test to}';

    protected $description = 'Send a test email to check the mail settings';

    public function handle(): int
    {
        $to = (string) $this->argument('to');
        $mailer = (string) config('mail.default');

        if (in_array($mailer, ['log', 'array'], true)) {
            $this->warn("MAIL_MAILER is \"{$mailer}\": emails are not really sent. Set MAIL_MAILER=smtp in .env, then run php artisan config:cache.");
        }

        try {
            Mail::raw(
                'This is a test from Maurisafe ('.config('app.url').").\nIf you can read it, sign-in codes will arrive too.",
                fn ($message) => $message->to($to)->subject('Maurisafe test email'),
            );
        } catch (Throwable $e) {
            $this->error('Sending failed: '.$e->getMessage());
            $this->line('Check MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME and MAIL_PASSWORD in .env, then run php artisan config:cache and try again.');

            return self::FAILURE;
        }

        $via = $mailer === 'smtp' ? config('mail.mailers.smtp.host') : $mailer;
        $this->info("Sent to {$to} via {$via}. Check the inbox, and the spam folder.");

        return self::SUCCESS;
    }
}
