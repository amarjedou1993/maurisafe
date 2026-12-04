<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Support\Demo;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Loads the demo content on a private preview server (MAURISAFE_DEMO=true): the course
 * catalogue, upcoming and past dates, requests, trainees, results, exam papers and reviews.
 * Safe to run again: it adds what is missing.
 *
 * The sample staff it creates (…@maurisafe.test) are only names in lists. On the server
 * they get a long random password nobody knows, so nobody can sign in with them. Real
 * people sign in with accounts made by `maurisafe:create-staff` or invited from Staff accounts.
 */
class DemoData extends Command
{
    protected $signature = 'maurisafe:demo-data';

    protected $description = 'Load demo courses, dates, trainees and reviews on a private preview server';

    public function handle(): int
    {
        if (Demo::seedingRefused()) {
            $this->error('This is the live site (MAURISAFE_DEMO is not true). Demo data is never loaded here.');

            return self::FAILURE;
        }

        $this->call('db:seed', ['--class' => DatabaseSeeder::class, '--force' => true]);

        if (app()->isProduction()) {
            $locked = 0;
            User::where('email', 'like', '%@maurisafe.test')->each(function (User $user) use (&$locked) {
                $user->forceFill(['password' => Str::password(40)])->save();
                $locked++;
            });
            $this->info("{$locked} sample staff accounts (@maurisafe.test) got a random password: they show in lists but cannot sign in.");
        }

        $this->info('Demo data loaded.');

        return self::SUCCESS;
    }
}
