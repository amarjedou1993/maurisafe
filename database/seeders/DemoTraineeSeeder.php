<?php

namespace Database\Seeders;

use App\Enums\EnrollmentStatus;
use App\Enums\ExamResult;
use App\Enums\IdType;
use App\Enums\SessionStatus;
use App\Enums\TrainingLanguage;
use App\Models\Course;
use App\Models\CourseSession;
use App\Models\ExamPaper;
use App\Models\ExamSession;
use App\Models\Trainee;
use App\Models\User;
use App\Support\Demo;
use App\Support\PaperStore;
use App\Support\Roster;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Local demo only: trainees on past sessions, their exams, scores and a few
 * scanned papers (drawn answer sheets), so the phase 4 screens have content.
 * Names and companies are made up.
 */
class DemoTraineeSeeder extends Seeder
{
    private const PEOPLE = [
        ['Mohamed Lemine Ould Ahmed', 'Atlantic Drilling SA', 'Rig technician'],
        ['Aïcha Mint Sidi', 'Sahel Mining Services', 'HSE officer'],
        ['Sidi Mohamed Ould Cheikh', 'Atlantic Drilling SA', 'Crane operator'],
        ['Fatimetou Mint Abdallahi', 'Tiris Energy', 'Site nurse'],
        ['Ahmed Salem Ould Boubacar', 'Nouadhibou Port Logistics', 'Supervisor'],
        ['Mariem Mint Ely', 'Sahel Mining Services', 'Lab technician'],
        ['Cheikh Ould Mohamed Vall', 'Tiris Energy', 'Electrician'],
        ['Khadijetou Mint Brahim', null, 'Teacher'],
        ['Moussa Diallo', 'Nouadhibou Port Logistics', 'Forklift driver'],
        ['Oumar Sy', 'Atlantic Drilling SA', 'Welder'],
        ['Abdoulaye Ba', 'Sahel Mining Services', 'Driller'],
        ['Mamadou Kane', 'Tiris Energy', 'Mechanic'],
        ['Vatimetou Mint Ahmedou', 'Sahel Mining Services', 'HR assistant'],
        ['Brahim Ould Isselmou', 'Nouadhibou Port Logistics', 'Dock worker'],
        ['Zeinebou Mint Mohamed', 'Tiris Energy', 'Planner'],
        ['Idrissa Sow', 'Atlantic Drilling SA', 'Scaffolder'],
        ['Hawa Diop', null, 'Student'],
        ['Yacoub Ould Ahmed Baba', 'Sahel Mining Services', 'Shift lead'],
    ];

    public function run(): void
    {
        if (Demo::seedingRefused()) {
            $this->command?->error('Refusing to seed demo trainees in production.');

            return;
        }

        $admin = User::where('role', 'admin')->first() ?? User::first();

        $trainees = collect(self::PEOPLE)->map(function ($p, $i) use ($admin) {
            [$name, $company, $job] = $p;

            return Trainee::firstOrCreate(['full_name' => $name], [
                'id_type' => $i % 7 === 3 ? IdType::Passport : IdType::NationalId,
                'id_number' => $i % 7 === 3 ? 'P'.(4810230 + $i * 37) : (string) (1120334500 + $i * 7919),
                'date_of_birth' => today()->subYears(22 + ($i * 3) % 24)->subDays($i * 41),
                'nationality' => str_contains($name, 'Ould') || str_contains($name, 'Mint') ? 'Mauritanian' : ($i % 2 ? 'Senegalese' : 'Mauritanian'),
                'company' => $company,
                'job_title' => $job,
                'phone' => '+222 '.(22 + $i % 5).' '.str_pad((string) (10 + $i * 3), 2, '0', STR_PAD_LEFT).' '.str_pad((string) (40 + $i), 2, '0').' '.str_pad((string) (11 + $i * 2), 2, '0'),
                'email' => $i % 3 === 0 ? Str::slug(Str::before($name, ' Ould'), '.').'@example.mr' : null,
                'created_by' => $admin?->id,
            ]);
        });

        // [course slug, days ago, trainee indexes, scores (null = absent, '' = not marked yet), make exam]
        $plan = [
            ['basic-first-aid-cpr-aed', 26, [0, 1, 2, 3, 4, 5, 6, 7, 8, 9], [14, 12, 8, 15, 11, 13, null, 10, 9, 12.5], true],
            ['work-at-height', 12, [0, 2, 9, 10, 11, 13, 15, 17], [13, 11, 15, 7, 12, 10, 14, ''], true],
            ['health-and-safety-awareness', 4, [3, 5, 12, 14, 16, 1, 4], ['', '', '', '', '', '', ''], true],
            ['risk-assessment-permit-to-work', 2, [6, 8, 13, 17], [], false],
        ];

        foreach ($plan as $n => [$slug, $ago, $who, $scores, $withExam]) {
            $course = Course::where('slug', $slug)->first();
            if (! $course) {
                continue;
            }
            $start = today()->subDays($ago);
            $session = CourseSession::updateOrCreate(['reference' => sprintf('PAST-%02d', $n + 1)], [
                'course_id' => $course->id,
                'starts_on' => $start,
                'ends_on' => $slug === 'risk-assessment-permit-to-work' ? $start->copy()->addDay() : null,
                'start_time' => '08:30',
                'delivery_mode' => 'in_person',
                'language' => $n % 2 ? TrainingLanguage::English : TrainingLanguage::Arabic,
                'location' => 'Maurisafe Training centre',
                'city' => 'Nouakchott',
                'capacity' => 16,
                'instructor_name' => 'Mohamed Abdallahi',
                'status' => SessionStatus::Completed,
                'is_public' => $n !== 1,
            ]);

            foreach ($who as $k => $index) {
                $enrollment = Roster::enrol($session, $trainees[$index], $admin);
                $absent = array_key_exists($k, $scores) && $scores[$k] === null;
                $enrollment->update(['status' => $absent ? EnrollmentStatus::NoShow : EnrollmentStatus::Attended]);
            }
            // Did not come, but still on the exam sheet as "Absent".
            $absentees = collect($who)->filter(fn ($index, $k) => array_key_exists($k, $scores) && $scores[$k] === null)->map(fn ($i) => $trainees[$i]);

            if (! $withExam || $session->examSessions()->exists()) {
                continue;
            }

            $exam = ExamSession::create([
                'course_session_id' => $session->id,
                'exam_date' => $session->ends_on ?? $session->starts_on,
                'max_score' => 15,
                'pass_percent' => 60,
                'distinction_percent' => $slug === 'health-and-safety-awareness' ? null : 80,
                'examiner_name' => 'Mohamed Abdallahi',
                'created_by' => $admin?->id,
            ]);
            Roster::syncExam($exam->load('courseSession'));
            foreach ($absentees as $t) {
                Roster::ensureAttempt($exam, $t);
            }

            foreach ($exam->attempts()->with('trainee')->get() as $attempt) {
                $k = array_search($trainees->search(fn ($t) => $t->id === $attempt->trainee_id), $who, true);
                $score = array_key_exists($k, $scores) ? $scores[$k] : '';
                if ($score === null) {
                    $attempt->update(['result' => ExamResult::Absent, 'result_recorded_by' => $admin?->id, 'result_recorded_at' => now()]);
                } elseif ($score !== '') {
                    [$result, $distinction] = $exam->grade((float) $score);
                    $attempt->update([
                        'score' => $score, 'max_score' => 15, 'result' => $result, 'with_distinction' => $distinction,
                        'result_recorded_by' => $admin?->id, 'result_recorded_at' => now()->subDays(max(0, $ago - 2)),
                        'certificate_number' => $result === ExamResult::Pass && $n === 0 ? sprintf('HQ-%07d', 2611040 + $k) : null,
                    ]);
                }
                // Scanned answer sheets for the first two exams (all but the absent and unmarked ones).
                if ($n < 2 && $score !== null && $score !== '' && $admin) {
                    $this->fakePaper($attempt, $admin, (float) $score);
                }
            }
        }
    }

    /** A drawn multiple-choice answer sheet, saved like an uploaded scan. */
    private function fakePaper($attempt, User $by, float $score): void
    {
        if (! function_exists('imagecreatetruecolor') || $attempt->papers()->exists()) {
            return;
        }

        $w = 1240;
        $h = 1754;
        $img = imagecreatetruecolor($w, $h);
        $paper = imagecolorallocate($img, 252, 251, 247);
        $ink = imagecolorallocate($img, 30, 41, 59);
        $soft = imagecolorallocate($img, 148, 163, 184);
        $pen = imagecolorallocate($img, 29, 53, 120);
        $red = imagecolorallocate($img, 185, 28, 28);
        imagefill($img, 0, 0, $paper);
        imagesetthickness($img, 3);
        imagerectangle($img, 70, 70, $w - 70, $h - 70, $ink);
        imagestring($img, 5, 110, 110, 'MAURISAFE  -  END OF COURSE KNOWLEDGE TEST', $ink);
        imagestring($img, 4, 110, 150, 'Answer sheet  -  mark one box per question', $ink);
        imagestring($img, 4, 110, 210, 'Candidate: '.Str::ascii($attempt->trainee->full_name), $pen);
        imagestring($img, 4, 110, 240, 'Date: '.$attempt->examSession->exam_date->format('d/m/Y'), $pen);
        imageline($img, 110, 290, $w - 110, 290, $soft);

        mt_srand(crc32($attempt->ulid));
        $wrong = 15 - (int) floor($score);
        for ($q = 1; $q <= 15; $q++) {
            $y = 330 + ($q - 1) * 80;
            imagestring($img, 5, 130, $y + 12, str_pad((string) $q, 2, ' ', STR_PAD_LEFT).'.', $ink);
            $right = mt_rand(0, 3);
            $chosen = $q <= $wrong ? ($right + 1 + mt_rand(0, 2)) % 4 : $right;
            foreach (['A', 'B', 'C', 'D'] as $c => $letter) {
                $x = 260 + $c * 170;
                imagestring($img, 4, $x - 30, $y + 12, $letter, $soft);
                imagerectangle($img, $x, $y, $x + 40, $y + 40, $soft);
                if ($c === $chosen) {
                    imagefilledrectangle($img, $x + 6, $y + 6, $x + 34, $y + 34, $pen);
                }
            }
            imagestring($img, 5, 980, $y + 12, $q <= $wrong ? 'x' : 'v', $q <= $wrong ? $red : $pen);
        }
        imagestring($img, 5, 820, 1560, 'Score: '.ExamSession::mark($score).' / 15', $red);
        imagesetthickness($img, 3);
        imageellipse($img, 900, 1568, 260, 70, $red);

        ob_start();
        imagepng($img, null, 6);
        $png = (string) ob_get_clean();
        imagedestroy($img);

        $path = now()->format('Y/m').'/'.Str::lower((string) Str::ulid()).'.png';
        Storage::disk(PaperStore::DISK)->put($path, $png);
        ExamPaper::create([
            'exam_attempt_id' => $attempt->id,
            'disk' => PaperStore::DISK,
            'path' => $path,
            'original_name' => 'scan_'.str_pad((string) $attempt->id, 4, '0', STR_PAD_LEFT).'.png',
            'mime_type' => 'image/png',
            'size_bytes' => strlen($png),
            'page_count' => 1,
            'sha256' => hash('sha256', $png),
            'uploaded_by' => $by->id,
        ]);
    }
}
