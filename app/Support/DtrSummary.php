<?php

namespace App\Support;

use App\Models\DtrEntry;
use Illuminate\Support\Collection;

/**
 * Turns a list of DtrEntry rows into the numbers shown on the dashboard.
 */
class DtrSummary
{
    /**
     * Counted by DAY. A day can have several duty times (rows), e.g. 8–10am and 4–6pm:
     * - present if at least one duty time was attended;
     * - absent only if every duty time that day was missed;
     * - a missed duty time on a day the scholar did come in adds its length as undertime;
     * - late, undertime and hours add up over all duty times.
     * Holidays / no-duty days are listed but don't count for or against attendance.
     */
    public static function from(Collection $entries): array
    {
        $days = $entries->groupBy(fn ($e) => substr((string) $e->date, 0, 10));

        $c = ['total_days' => 0, 'present' => 0, 'absent' => 0, 'holiday' => 0, 'regular' => 0, 'regular_on_time' => 0,
            'swap' => 0, 'change_sched' => 0, 'late_days' => 0, 'missed_duty_times' => 0, 'missed_minutes' => 0];

        foreach ($days as $rows) {
            $duty = $rows->where('status', '!=', 'holiday');
            if ($duty->isEmpty()) {
                $c['holiday']++;

                continue;
            }
            $c['total_days']++;
            $attended = $duty->where('status', '!=', 'absent');
            if ($attended->isEmpty()) {
                $c['absent']++;

                continue;
            }
            $c['present']++;

            // The day's kind comes from its first attended duty time.
            $kind = $attended->sortBy('shift')->first()->status;
            if (isset($c[$kind])) {
                $c[$kind]++;
            }
            $late = (int) $attended->sum('late_minutes') > 0;
            if ($kind === 'regular' && ! $late) {
                $c['regular_on_time']++;
            }
            if ($late) {
                $c['late_days']++;
            }

            // Came in, but skipped another duty time that day: that duty's length is undertime.
            foreach ($duty->where('status', 'absent') as $missed) {
                $c['missed_duty_times']++;
                $in = DtrEntry::toMinutes($missed->sched_in);
                $out = DtrEntry::toMinutes($missed->sched_out);
                $c['missed_minutes'] += ($in !== null && $out !== null && $out > $in) ? $out - $in : 0;
            }
        }

        $attendedRows = $entries->whereNotIn('status', DtrEntry::NO_TIME_STATUSES);

        // Every N minutes late in a month (default 240) counts as 1 absence.
        // Counted month by month, so lates don't carry over into the next month.
        $per = self::lateMinutesPerAbsence();
        $lateByMonth = $attendedRows->groupBy(fn ($e) => substr((string) $e->date, 0, 7))
            ->map(fn ($month) => (int) $month->sum('late_minutes'));
        $lateAbsences = $per ? (int) $lateByMonth->sum(fn ($min) => intdiv($min, $per)) : 0;

        return [
            'total_days' => $c['total_days'],
            'present' => $c['present'],
            'regular' => $c['regular'],
            'regular_on_time' => $c['regular_on_time'],
            'swap' => $c['swap'],
            'change_sched' => $c['change_sched'],
            'absent' => $c['absent'],
            'late_absences' => $lateAbsences,                // absences that come from lates
            'total_absent' => $c['absent'] + $lateAbsences,  // what counts against the scholar
            // Late minutes so far toward the next absence (one month only; null for "all time").
            'late_toward_next' => $per && $lateByMonth->count() === 1 ? $lateByMonth->first() % $per : null,
            'holiday' => $c['holiday'],
            'late_days' => $c['late_days'],
            'missed_duty_times' => $c['missed_duty_times'], // e.g. came 8–10am, skipped 4–6pm
            'late_minutes' => (int) $attendedRows->sum('late_minutes'),
            'undertime_minutes' => (int) $attendedRows->sum('undertime_minutes') + $c['missed_minutes'],
            'minutes_rendered' => (int) $attendedRows->sum('minutes_rendered'),
        ];
    }

    public static function lateMinutesPerAbsence(): int
    {
        return max(0, (int) config('app.late_minutes_per_absence', 240));
    }

    /** 125 -> "2h 5m" */
    public static function hm(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h ? "{$h}h {$m}m" : "{$m}m";
    }
}
