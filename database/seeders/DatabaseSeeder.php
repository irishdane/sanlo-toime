<?php

namespace Database\Seeders;

use App\Models\DtrEntry;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DatabaseSeeder extends Seeder
{
    /**
     * Demo scholar (login: scholar@example.com / password) with one month of sample DTR.
     */
    public function run(): void
    {
        $user = User::factory()->create([
            'name' => 'Demo Scholar',
            'student_no' => '2026-00001',
            'email' => 'scholar@example.com',
            'sched_in' => '08:00',
            'sched_out' => '12:00',
        ]);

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
                'sched_in' => $s[3] ?? $user->sched_in,
                'sched_out' => $s[4] ?? $user->sched_out,
                'remarks' => $s[5] ?? null,
            ]);
            $day->addDay();
        }
    }
}
