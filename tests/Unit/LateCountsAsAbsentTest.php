<?php

namespace Tests\Unit;

use App\Models\DtrEntry;
use App\Support\DtrSummary;
use Tests\TestCase;

class LateCountsAsAbsentTest extends TestCase
{
    private function day(string $date, int $late, string $status = 'regular'): DtrEntry
    {
        return new DtrEntry(['date' => $date, 'status' => $status, 'late_minutes' => $late]);
    }

    public function test_240_minutes_late_in_a_month_is_one_absence(): void
    {
        $s = DtrSummary::from(collect([
            $this->day('2026-12-01', 100),
            $this->day('2026-12-02', 100),
            $this->day('2026-12-03', 39),
        ]));
        $this->assertSame(0, $s['late_absences']);
        $this->assertSame(239, $s['late_toward_next']);

        $s = DtrSummary::from(collect([
            $this->day('2026-12-01', 100),
            $this->day('2026-12-02', 100),
            $this->day('2026-12-03', 40),
            $this->day('2026-12-04', 0, 'absent'),
        ]));
        $this->assertSame(1, $s['late_absences']);
        $this->assertSame(1, $s['absent']);
        $this->assertSame(2, $s['total_absent']);
        $this->assertSame(0, $s['late_toward_next']);
        $this->assertSame(3, $s['present']); // the days themselves were still attended
    }

    public function test_every_240_minutes_adds_another(): void
    {
        $s = DtrSummary::from(collect([$this->day('2026-12-01', 250), $this->day('2026-12-02', 250)]));

        $this->assertSame(2, $s['late_absences']); // 500 min
        $this->assertSame(20, $s['late_toward_next']);
    }

    public function test_lates_do_not_carry_over_between_months(): void
    {
        $s = DtrSummary::from(collect([$this->day('2026-11-30', 200), $this->day('2026-12-01', 200)]));

        $this->assertSame(0, $s['late_absences']); // 200 + 200 in different months
        $this->assertNull($s['late_toward_next']);
    }

    public function test_rule_can_be_changed_or_turned_off(): void
    {
        config(['app.late_minutes_per_absence' => 120]);
        $this->assertSame(2, DtrSummary::from(collect([$this->day('2026-12-01', 250)]))['late_absences']);

        config(['app.late_minutes_per_absence' => 0]);
        $s = DtrSummary::from(collect([$this->day('2026-12-01', 999)]));
        $this->assertSame(0, $s['late_absences']);
        $this->assertSame(0, $s['total_absent']);
    }
}
