<?php

namespace Database\Seeders;

use App\Enums\RequestType;
use App\Models\ContactMessage;
use App\Models\CourseSession;
use App\Models\Registration;
use App\Support\Demo;
use Illuminate\Database\Seeder;

/**
 * Local demo only: a handful of seat requests and contact messages spread over
 * the last two weeks, so the dashboard inbox and trend lines have something to show.
 */
class DemoInboxSeeder extends Seeder
{
    public function run(): void
    {
        if (Demo::seedingRefused()) {
            $this->command?->error('Refusing to seed demo requests in production.');

            return;
        }

        $sessions = CourseSession::with('course')->orderBy('starts_on')->get();
        if ($sessions->isEmpty()) {
            return;
        }

        $people = [
            // name, company, participants, days ago, hours ago, status, private
            ['Mohamed Lemine', 'SNIM', 4, 0, 2, 'new', false],
            ['Aïcha Mint Ahmed', null, 1, 0, 5, 'new', false],
            ['Sidi Ould Cheikh', 'Kinross Tasiast', 12, 1, 3, 'new', true],
            ['Fatimetou Ba', 'Total Energies', 2, 2, 6, 'contacted', false],
            ['Oumar Diallo', null, 1, 4, 1, 'contacted', false],
            ['Mariem Sall', 'Port Autonome', 6, 6, 2, 'new', false],
            ['Brahim Ould Sidi', 'MCM', 3, 9, 4, 'enrolled', false],
            ['Khadijetou Kane', null, 1, 12, 7, 'contacted', false],
        ];

        foreach ($people as $i => [$name, $company, $count, $days, $hours, $status, $private]) {
            $session = $sessions[$i % $sessions->count()];
            Registration::firstOrCreate(['full_name' => $name], [
                'course_id' => $session->course_id,
                'course_session_id' => $private ? null : $session->id,
                'request_type' => $private ? RequestType::PrivateSession : RequestType::PublicSeat,
                'phone' => '+222 4'.str_pad((string) (1000000 + $i * 7919), 7, '0', STR_PAD_LEFT),
                'company' => $company,
                'participants' => $count,
                'locale' => $i % 2 ? 'ar' : 'en',
                'status' => $status,
            ])->forceFill(['created_at' => now()->subDays($days)->subHours($hours)])->save();
        }

        $messages = [
            ['Ahmed Salem', 'Chinguitel', 'Quote for an in-house first aid course', 0, 1, 'new'],
            ['Nana Mint Mohamed', null, 'Certificate copy', 3, 2, 'new'],
            ['Yacoub Fall', 'BMCI', 'Consultancy: fire risk assessment', 8, 5, 'read'],
        ];
        foreach ($messages as [$name, $company, $subject, $days, $hours, $status]) {
            ContactMessage::firstOrCreate(['name' => $name], [
                'company' => $company,
                'subject' => $subject,
                'message' => $subject.'. Please call me back.',
                'email' => null,
                'locale' => 'en',
                'status' => $status,
            ])->forceFill(['created_at' => now()->subDays($days)->subHours($hours)])->save();
        }
    }
}
