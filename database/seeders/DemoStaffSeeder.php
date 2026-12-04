<?php

namespace Database\Seeders;

use App\Models\User;
use App\Support\Demo;
use Illuminate\Database\Seeder;

/**
 * Local development only. One demo account per role, with real-looking names so the
 * sidebar and the greeting read like a real office ("Good morning, Lalla").
 * Password "password" and no two-step sign-in yet.
 *
 * Safe to run again on an existing database: it adds missing accounts and renames
 * the old placeholder names ("Super Admin", "Office Admin", "External Reviewer").
 * It never touches a name that someone changed by hand.
 *
 *   php artisan db:seed --class=DemoStaffSeeder
 */
class DemoStaffSeeder extends Seeder
{
    /** email => [factory state, name, old placeholder name] */
    public const ACCOUNTS = [
        'super@maurisafe.test' => ['superAdmin', 'Yahya Ould Taleb', 'Super Admin'],
        'admin@maurisafe.test' => ['admin', 'Lalla Mint Bouna', 'Office Admin'],
        'reviewer@maurisafe.test' => ['reviewer', 'Hamza Ould Dahi', 'External Reviewer'],
    ];

    public function run(): void
    {
        if (Demo::seedingRefused()) {
            $this->command?->error('Refusing to seed demo data on the live site (set MAURISAFE_DEMO=true only on a preview server).');

            return;
        }

        foreach (self::ACCOUNTS as $email => [$state, $name, $placeholder]) {
            $user = User::where('email', $email)->first();

            if (! $user) {
                User::factory()->{$state}()->create(['name' => $name, 'email' => $email]);
            } elseif ($user->name === $placeholder) {
                $user->forceFill(['name' => $name])->save();
            }
        }
    }
}
