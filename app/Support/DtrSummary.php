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

        return [
            'total_days' => $duty->count(),
            'present' => $present->count(),
            'regular' => $byStatus('regular')->count(),
            'regular_on_time' => $byStatus('regular')->where('late_minutes', 0)->count(),
            'swap' => $byStatus('swap')->count(),
            'change_sched' => $byStatus('change_sched')->count(),
            'absent' => $byStatus('absent')->count(),
            'holiday' => $byStatus('holiday')->count(),
            'late_days' => $late->count(),
            'late_minutes' => (int) $present->sum('late_minutes'),
            'undertime_minutes' => (int) $present->sum('undertime_minutes'),
            'minutes_rendered' => (int) $present->sum('minutes_rendered'),
        ];
    }

    /** 125 -> "2h 5m" */
    public static function hm(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return $h ? "{$h}h {$m}m" : "{$m}m";
    }
}
