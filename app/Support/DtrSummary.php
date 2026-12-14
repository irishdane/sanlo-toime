<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * Turns a list of DtrEntry rows into the numbers shown on the dashboard.
 */
class DtrSummary
{
    public static function from(Collection $entries): array
    {
        // Holidays / no-duty days are listed but don't count for or against attendance.
        $duty = $entries->where('status', '!=', 'holiday');
        $present = $duty->where('status', '!=', 'absent');
        $late = $present->where('late_minutes', '>', 0);

        $byStatus = fn (string $status) => $entries->where('status', $status);

        // Every N minutes late in a month (default 240) counts as 1 absence.
        // Counted month by month, so lates don't carry over into the next month.
        $per = self::lateMinutesPerAbsence();
        $lateByMonth = $present->groupBy(fn ($e) => substr((string) $e->date, 0, 7))
            ->map(fn ($month) => (int) $month->sum('late_minutes'));
        $lateAbsences = $per ? (int) $lateByMonth->sum(fn ($min) => intdiv($min, $per)) : 0;
        $absent = $byStatus('absent')->count();

        return [
            'total_days' => $duty->count(),
            'present' => $present->count(),
            'regular' => $byStatus('regular')->count(),
            'regular_on_time' => $byStatus('regular')->where('late_minutes', 0)->count(),
            'swap' => $byStatus('swap')->count(),
            'change_sched' => $byStatus('change_sched')->count(),
            'absent' => $absent,
            'late_absences' => $lateAbsences,           // absences that come from lates
            'total_absent' => $absent + $lateAbsences,  // what counts against the scholar
            // Late minutes so far toward the next absence (one month only; null for "all time").
            'late_toward_next' => $per && $lateByMonth->count() === 1 ? $lateByMonth->first() % $per : null,
            'holiday' => $byStatus('holiday')->count(),
            'late_days' => $late->count(),
            'late_minutes' => (int) $present->sum('late_minutes'),
            'undertime_minutes' => (int) $present->sum('undertime_minutes'),
            'minutes_rendered' => (int) $present->sum('minutes_rendered'),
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
