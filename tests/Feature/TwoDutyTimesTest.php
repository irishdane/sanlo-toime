<?php

namespace Tests\Feature;

use App\Models\DtrEntry;
use App\Models\User;
use App\Services\DtrReader;
use App\Support\DtrSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Scholars with two duty times in one day, e.g. 8–10am and 4–6pm. */
class TwoDutyTimesTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->confirmed()->create();
    }

    public function test_schedule_saves_two_times_on_a_day_in_order(): void
    {
        $this->actingAs($this->user)->put('/schedule', ['days' => [
            1 => ['duty' => '1', 'times' => [['in' => '16:00', 'out' => '18:00'], ['in' => '08:00', 'out' => '10:00']]],
            2 => ['duty' => '1', 'times' => [['in' => '08:00', 'out' => '12:00'], ['in' => '', 'out' => '']]], // blank extra ignored
        ]])->assertRedirect(route('dashboard'));

        $map = $this->user->fresh()->scheduleMap();
        $this->assertSame([['in' => '08:00', 'out' => '10:00'], ['in' => '16:00', 'out' => '18:00']], $map[1]);
        $this->assertSame([['in' => '08:00', 'out' => '12:00']], $map[2]);
    }

    public function test_overlapping_times_are_rejected(): void
    {
        $this->actingAs($this->user)->from('/schedule')->put('/schedule', ['days' => [
            1 => ['duty' => '1', 'times' => [['in' => '08:00', 'out' => '11:00'], ['in' => '10:00', 'out' => '12:00']]],
        ]])->assertSessionHasErrors('days.1.times.1.in');
    }

    public function test_two_rows_on_one_date_are_saved_separately(): void
    {
        $this->actingAs($this->user)->post('/dtr', ['rows' => [
            ['date' => '2026-12-07', 'shift' => 1, 'status' => 'regular', 'sched_in' => '08:00', 'sched_out' => '10:00', 'time_in' => '08:05', 'time_out' => '10:00'],
            ['date' => '2026-12-07', 'shift' => 2, 'status' => 'regular', 'sched_in' => '16:00', 'sched_out' => '18:00', 'time_in' => '16:10', 'time_out' => '17:50'],
        ]])->assertRedirect()->assertSessionHas('status', 'Saved 1 day(s) to your DTR.');

        $rows = DtrEntry::where('user_id', $this->user->id)->orderBy('shift')->get();
        $this->assertCount(2, $rows);
        $this->assertSame([5, 10], $rows->pluck('late_minutes')->all());

        // Saving the same date + duty again updates it instead of adding a third row.
        $this->actingAs($this->user)->post('/dtr', ['rows' => [
            ['date' => '2026-12-07', 'shift' => 2, 'status' => 'regular', 'sched_in' => '16:00', 'sched_out' => '18:00', 'time_in' => '16:00', 'time_out' => '18:00'],
        ]]);
        $this->assertSame(2, DtrEntry::where('user_id', $this->user->id)->count());
        $this->assertSame(0, DtrEntry::where('shift', 2)->first()->late_minutes);
    }

    public function test_summary_counts_days_not_duty_times(): void
    {
        $e = fn ($date, $shift, $status, $si, $so, $ti = null, $to = null) => tap(new DtrEntry([
            'date' => $date, 'shift' => $shift, 'status' => $status, 'sched_in' => $si, 'sched_out' => $so, 'time_in' => $ti, 'time_out' => $to,
        ]))->computeMinutes();

        $s = DtrSummary::from(collect([
            // Mon: both duties, 5 + 10 min late
            $e('2026-12-07', 1, 'regular', '08:00', '10:00', '08:05', '10:00'),
            $e('2026-12-07', 2, 'regular', '16:00', '18:00', '16:10', '18:00'),
            // Tue: came in the morning, skipped 4–6pm → present, 120 min undertime
            $e('2026-12-08', 1, 'regular', '08:00', '10:00', '08:00', '10:00'),
            $e('2026-12-08', 2, 'absent', '16:00', '18:00'),
            // Wed: missed both → 1 absent day
            $e('2026-12-09', 1, 'absent', '08:00', '10:00'),
            $e('2026-12-09', 2, 'absent', '16:00', '18:00'),
        ]));

        $this->assertSame(3, $s['total_days']);
        $this->assertSame(2, $s['present']);
        $this->assertSame(1, $s['absent']);
        $this->assertSame(1, $s['late_days']);
        $this->assertSame(15, $s['late_minutes']);
        $this->assertSame(1, $s['missed_duty_times']);
        $this->assertSame(120, $s['undertime_minutes']);
        $this->assertSame(115 + 110 + 120, $s['minutes_rendered']); // 08:05–10:00, 16:10–18:00, 08:00–10:00
    }

    public function test_ai_reader_keeps_two_rows_for_one_day(): void
    {
        $out = DtrReader::normalize(['rows' => [
            ['day' => 7, 'time_in' => '8:00', 'time_out' => '10:00', 'kind' => 'worked'],
            ['day' => 7, 'time_in' => '4:00', 'time_out' => '6:00', 'kind' => 'worked'],
            ['day' => 7, 'time_in' => '4:00', 'time_out' => '6:00', 'kind' => 'worked'], // exact repeat
            ['day' => 3, 'time_in' => '8:00', 'time_out' => '12:00', 'kind' => 'worked'],
        ]]);

        $this->assertSame([3, 7, 7], array_column($out['rows'], 'day'));
        $this->assertSame(['8:00', '4:00'], array_column(array_slice($out['rows'], 1), 'time_in'));
    }

    public function test_edit_cannot_create_a_duplicate_duty(): void
    {
        $a = DtrEntry::create(['user_id' => $this->user->id, 'date' => '2026-12-07', 'shift' => 1, 'status' => 'regular']);
        $b = DtrEntry::create(['user_id' => $this->user->id, 'date' => '2026-12-07', 'shift' => 2, 'status' => 'regular']);

        $this->actingAs($this->user)->from(route('entries.edit', $b))
            ->put(route('entries.update', $b), ['date' => '2026-12-07', 'shift' => 1, 'status' => 'regular'])
            ->assertSessionHasErrors('date');

        $this->actingAs($this->user)->put(route('entries.update', $b), ['date' => '2026-12-07', 'shift' => 3, 'status' => 'regular'])
            ->assertRedirect();
        $this->assertSame(3, $b->fresh()->shift);
        $this->assertSame(1, $a->fresh()->shift);
    }

    public function test_missed_duty_time_keeps_its_schedule_and_counts_as_undertime(): void
    {
        $this->actingAs($this->user)->put('/schedule', ['days' => [
            1 => ['duty' => '1', 'times' => [['in' => '08:00', 'out' => '10:00'], ['in' => '16:00', 'out' => '18:00']]],
        ]]);

        // The form sends no times for an absent row.
        $this->actingAs($this->user)->post('/dtr', ['rows' => [
            ['date' => '2026-12-14', 'shift' => 1, 'status' => 'regular', 'sched_in' => '08:00', 'sched_out' => '10:00', 'time_in' => '08:00', 'time_out' => '10:00'],
            ['date' => '2026-12-14', 'shift' => 2, 'status' => 'absent'],
        ]]);

        $missed = DtrEntry::where('shift', 2)->first();
        $this->assertSame('16:00', substr($missed->sched_in, 0, 5));
        $this->assertSame('18:00', substr($missed->sched_out, 0, 5));

        $s = DtrSummary::from($this->user->dtrEntries()->get());
        $this->assertSame(1, $s['present']);
        $this->assertSame(0, $s['absent']);
        $this->assertSame(120, $s['undertime_minutes']);
    }

    public function test_edit_page_adds_another_duty_with_its_own_times(): void
    {
        // Weekly schedule says one duty on Tuesdays; this Tuesday was split into 8–10am and 4–6pm.
        $first = DtrEntry::create(['user_id' => $this->user->id, 'date' => '2026-12-01', 'shift' => 1, 'status' => 'regular',
            'sched_in' => '08:00', 'sched_out' => '10:00', 'time_in' => '08:00', 'time_out' => '10:00']);

        $this->actingAs($this->user)->get(route('entries.edit', $first))
            ->assertOk()->assertSee('Add another duty on this day');

        $this->actingAs($this->user)->post(route('entries.add-duty', $first), [
            'duty_status' => 'regular', 'duty_sched_in' => '16:00', 'duty_sched_out' => '18:00',
            'duty_time_in' => '16:20', 'duty_time_out' => '18:00',
        ])->assertRedirect(route('entries.edit', $first))->assertSessionHas('status', 'Added the 2nd duty for Tue, Dec 1.');

        $second = DtrEntry::where('shift', 2)->first();
        $this->assertSame('2026-12-01', $second->date);
        $this->assertSame(20, $second->late_minutes);
        $this->assertSame([], $this->user->fresh()->scheduleMap()[2] ?? [], 'My Schedule is not changed');

        $this->actingAs($this->user)->get(route('entries.edit', $first))->assertSee('2nd duty');
    }

    public function test_added_duty_needs_a_scheduled_time_and_owner(): void
    {
        $first = DtrEntry::create(['user_id' => $this->user->id, 'date' => '2026-12-01', 'shift' => 1, 'status' => 'regular']);

        $this->actingAs($this->user)->post(route('entries.add-duty', $first), ['duty_status' => 'regular', 'duty_sched_in' => '18:00', 'duty_sched_out' => '16:00'])
            ->assertSessionHasErrors('duty_sched_out');

        $other = User::factory()->confirmed()->create();
        $this->actingAs($other)->post(route('entries.add-duty', $first), ['duty_status' => 'regular', 'duty_sched_in' => '16:00', 'duty_sched_out' => '18:00'])
            ->assertForbidden();

        $this->assertSame(1, DtrEntry::count());
    }
}
