<?php

namespace Database\Seeders;

use App\Enums\SessionStatus;
use App\Enums\TrainingLanguage;
use App\Models\Course;
use App\Models\CourseSession;
use Illuminate\Database\Seeder;

/**
 * Local demo only: public sessions spread over the coming weeks so the
 * "Upcoming courses" tables have content. Dates are relative to today,
 * so the demo never runs out. Real sessions are added in the phase 3 admin.
 */
class DemoSessionSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Refusing to seed demo sessions in production.');

            return;
        }

        $plan = [
            // slug, starts in N days, length in days, language
            ['basic-first-aid-cpr-aed', 12, 1, TrainingLanguage::French],
            ['health-and-safety-awareness', 15, 1, TrainingLanguage::English],
            ['risk-assessment-permit-to-work', 19, 2, TrainingLanguage::French],
            ['basic-fire-safety-emergency-response', 26, 1, TrainingLanguage::Arabic],
            ['working-at-height-fall-protection', 33, 1, TrainingLanguage::French],
            ['basic-first-aid-cpr-aed', 40, 1, TrainingLanguage::English],
            ['confined-space-entry-standby-awareness', 47, 1, TrainingLanguage::French],
        ];

        foreach ($plan as $i => [$slug, $in, $length, $language]) {
            $course = Course::where('slug', $slug)->first();
            if (! $course) {
                continue;
            }
            $start = today()->addDays($in);
            CourseSession::updateOrCreate(['reference' => sprintf('DEMO-%02d', $i + 1)], [
                'course_id' => $course->id,
                'starts_on' => $start,
                'ends_on' => $length > 1 ? $start->copy()->addDays($length - 1) : null,
                'start_time' => '08:30',
                'delivery_mode' => 'in_person',
                'language' => $language,
                'location' => 'Maurisafe Training centre',
                'city' => 'Nouakchott',
                'capacity' => 16,
                'status' => SessionStatus::Scheduled,
                'is_public' => true,
            ]);
        }
    }
}
