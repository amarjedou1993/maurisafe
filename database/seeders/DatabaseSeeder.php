<?php

namespace Database\Seeders;

use App\Support\Demo;
use Illuminate\Database\Seeder;

/**
 * Local development only. Creates the course catalogue with demo dates, and one account per role, all with the
 * password "password". Sign-in codes go to the mail log locally
 * (storage/logs/laravel.log). On the live server, create the first super admin with
 * `php artisan maurisafe:create-staff` instead.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (Demo::seedingRefused()) {
            $this->command?->error('Refusing to seed demo data on the live site (set MAURISAFE_DEMO=true only on a preview server).');

            return;
        }

        // One account per role, with real-looking names (see DemoStaffSeeder).
        $this->call(DemoStaffSeeder::class);

        // Public site content: the real course catalogue plus demo dates and demo inbox requests,
        // then demo trainees with exam results on past sessions (phase 4),
        // then two demo reviewers with assigned courses and a few reviews (phase 5).
        $this->call([CourseCatalogSeeder::class, DemoSessionSeeder::class, DemoInboxSeeder::class, DemoTraineeSeeder::class, DemoReviewSeeder::class]);
    }
}
