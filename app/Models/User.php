<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'student_no',
        'schedule_set_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'schedule_set_at' => 'datetime',
        ];
    }

    public function dtrEntries(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DtrEntry::class);
    }

    public function dtrUploads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DtrUpload::class);
    }

    public function dutySchedules(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(DutySchedule::class)->orderBy('day');
    }

    /** [isoDay => ['in' => '08:00', 'out' => '12:00']] for duty days only. */
    public function scheduleMap(): array
    {
        return $this->dutySchedules
            ->mapWithKeys(fn (DutySchedule $s) => [$s->day => ['in' => $s->time_in, 'out' => $s->time_out]])
            ->all();
    }
}
