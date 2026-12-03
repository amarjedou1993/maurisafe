<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Local development only. Creates the course catalogue with demo dates, and one account per role, all with the
 * password "password" and no two-factor yet (each is asked to set it up
 * on first sign-in). On the live server, create the first super admin with
 * `php artisan maurisafe:create-staff` instead.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo accounts in production.');

            return;
        }

        User::factory()->superAdmin()->create(['name' => 'Super Admin', 'email' => 'super@maurisafe.test']);
        User::factory()->admin()->create(['name' => 'Office Admin', 'email' => 'admin@maurisafe.test']);
        User::factory()->reviewer()->create(['name' => 'External Reviewer', 'email' => 'reviewer@maurisafe.test']);

        // Public site content: the real course catalogue plus demo dates and demo inbox requests,
        // then demo trainees with exam results on past sessions (phase 4),
        // then two demo reviewers with assigned courses and a few reviews (phase 5).
        $this->call([CourseCatalogSeeder::class, DemoSessionSeeder::class, DemoInboxSeeder::class, DemoTraineeSeeder::class, DemoReviewSeeder::class]);
    }
}
