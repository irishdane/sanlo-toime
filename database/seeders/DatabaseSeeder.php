<?php

namespace Database\Seeders;

use App\Models\DtrEntry;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Local demo accounts, all with the password "password":
     * scholar@example.com (with one month of sample DTR), head@example.com (Head Librarian
     * of Reader's Information Services) and coordinator@example.com (OSA coordinator).
     */
    public function run(): void
    {
        // Never create the demo account (with its public password) on the live site.
        if (app()->environment('production')) {
            $this->command?->warn('Skipping demo data in production.');

            return;
        }

        $user = User::factory()->create([
            'name' => 'Demo Scholar',
            'student_no' => '2026-00001',
            'email' => 'scholar@example.com',
            'schedule_set_at' => now(),
            'section_id' => ($ris = Section::where('name', "Reader's Information Services")->first())->id,
            'section_confirmed_at' => now(),
        ]);

        User::factory()->head()->create(['name' => 'Demo Head Librarian', 'email' => 'head@example.com'])
            ->headSections()->sync([$ris->id]);
        User::factory()->coordinator()->create(['name' => 'Demo Coordinator', 'email' => 'coordinator@example.com']);
        // A new scholar waiting for the head to confirm them.
        User::factory()->create(['name' => 'Waiting Scholar', 'email' => 'new.scholar@example.com', 'section_id' => $ris->id, 'schedule_set_at' => now()]);

        // Duty Mon–Fri 08:00–12:00, plus a half day on Saturday.
        foreach ([1, 2, 3, 4, 5] as $day) {
            $user->dutySchedules()->create(['day' => $day, 'time_in' => '08:00', 'time_out' => '12:00']);
        }
        $user->dutySchedules()->create(['day' => 6, 'time_in' => '09:00', 'time_out' => '11:00']);

        $start = Carbon::now()->startOfMonth();
        $samples = [
            ['regular', '07:55', '12:01'], ['regular', '08:12', '12:00'], ['swap', '13:00', '17:00', '13:00', '17:00', 'Swapped with a co-scholar'],
            ['regular', '08:00', '11:45'], ['absent', null, null, null, null, 'Sick'], ['regular', '08:25', '12:05'],
            ['change_sched', '10:05', '14:00', '10:00', '14:00', 'Exam week schedule'], ['regular', '07:58', '12:00'],
        ];

        $day = $start->copy();
        foreach ($samples as $s) {
            while ($day->isWeekend()) {
                $day->addDay();
            }
            DtrEntry::create([
                'user_id' => $user->id,
                'date' => $day->toDateString(),
                'status' => $s[0],
                'time_in' => $s[1],
                'time_out' => $s[2],
                'sched_in' => $s[3] ?? '08:00',
                'sched_out' => $s[4] ?? '12:00',
                'remarks' => $s[5] ?? null,
            ]);
            $day->addDay();
        }
    }
}
