<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

class DtrEntry extends Model
{
    public const STATUSES = [
        'regular' => 'Regular schedule',
        'swap' => 'Swapped schedule',
        'change_sched' => 'Change of schedule',
        'absent' => 'Absent',
        'holiday' => 'Holiday / no duty',
    ];

    /** Days with no times on purpose: nothing to compute. */
    public const NO_TIME_STATUSES = ['absent', 'holiday'];

    protected $fillable = [
        'user_id', 'dtr_upload_id', 'date', 'shift', 'status',
        'sched_in', 'sched_out', 'time_in', 'time_out',
        'late_minutes', 'undertime_minutes', 'remarks',
    ];

    /** Most scholars have one duty time a day; some have two or three (e.g. 8–10am and 4–6pm). */
    public const MAX_SHIFTS = 3;

    protected $casts = ['shift' => 'integer'];

    /** "1st", "2nd", "3rd": which duty time of the day this is. */
    public function shiftLabel(): string
    {
        return [1 => '1st', 2 => '2nd', 3 => '3rd'][$this->shift] ?? $this->shift.'th';
    }

    protected static function booted(): void
    {
        // Late / undertime / rendered minutes are always derived from the times.
        static::saving(fn (DtrEntry $entry) => $entry->computeMinutes());
    }

    public static function toMinutes(?string $time): ?int
    {
        if (! $time || ! preg_match('/^(\d{1,2}):(\d{2})/', $time, $m)) {
            return null;
        }

        return (int) $m[1] * 60 + (int) $m[2];
    }

    public function computeMinutes(): void
    {
        if (in_array($this->status, self::NO_TIME_STATUSES, true)) {
            $this->late_minutes = 0;
            $this->undertime_minutes = 0;
            $this->minutes_rendered = 0;

            return;
        }

        $schedIn = self::toMinutes($this->sched_in);
        $schedOut = self::toMinutes($this->sched_out);
        $in = self::toMinutes($this->time_in);
        $out = self::toMinutes($this->time_out);

        // If times are given, compute late; otherwise keep a manually typed value.
        if ($schedIn !== null && $in !== null) {
            $this->late_minutes = max(0, $in - $schedIn);
        }
        if ($schedOut !== null && $out !== null) {
            $this->undertime_minutes = max(0, $schedOut - $out);
        }
        $this->late_minutes = (int) ($this->late_minutes ?? 0);
        $this->undertime_minutes = (int) ($this->undertime_minutes ?? 0);
        $this->minutes_rendered = ($in !== null && $out !== null && $out > $in) ? $out - $in : 0;
    }

    public function dateCarbon(): Carbon
    {
        return Carbon::parse($this->date);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? $this->status;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(DtrUpload::class, 'dtr_upload_id');
    }
}
