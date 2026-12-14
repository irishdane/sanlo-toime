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
    public const ROLE_SCHOLAR = 'scholar';

    public const ROLE_HEAD = 'head';             // Head Librarian of one or more sections

    public const ROLE_COORDINATOR = 'coordinator'; // OSA coordinator: sees every section

    /**
     * `role` and `section_confirmed_at` are deliberately NOT fillable,
     * so nobody can make themselves a head or confirm themselves from a form.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'student_no',
        'schedule_set_at',
        'section_id',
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
            'section_confirmed_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    /** Is this the coordinator's fixed email (COORDINATOR_EMAIL in .env)? */
    public static function isCoordinatorEmail(?string $email): bool
    {
        $fixed = config('app.coordinator_email');

        return $fixed && strtolower(trim((string) $email)) === $fixed;
    }

    /** Validation rule: the coordinator's email can't be used for any other account. */
    public static function notCoordinatorEmail(): \Closure
    {
        return function (string $attribute, mixed $value, \Closure $fail) {
            if (self::isCoordinatorEmail($value)) {
                $fail('This email is reserved for the coordinator.');
            }
        };
    }

    public function isScholar(): bool
    {
        return ($this->role ?? self::ROLE_SCHOLAR) === self::ROLE_SCHOLAR;
    }

    public function isHead(): bool
    {
        return $this->role === self::ROLE_HEAD;
    }

    public function isCoordinator(): bool
    {
        return $this->role === self::ROLE_COORDINATOR;
    }

    /** Heads and the coordinator: people who view scholars' records. */
    public function isStaff(): bool
    {
        return $this->isHead() || $this->isCoordinator();
    }

    public function roleLabel(): string
    {
        return match (true) {
            $this->isCoordinator() => 'Coordinator',
            $this->isHead() => 'Head Librarian',
            default => 'Scholar',
        };
    }

    /** The scholar's one section. */
    public function section(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /** The sections a head librarian looks after. */
    /** Cached ids of headSections() for this request. */
    private ?array $headSectionIds = null;

    public function headSections(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Section::class, 'head_section')->orderBy('name');
    }

    /** Scholars this staff member is responsible for (confirmed or waiting). Empty for scholars. */
    public function managedScholars(): \Illuminate\Database\Eloquent\Builder
    {
        $query = self::query()->where('role', self::ROLE_SCHOLAR)->whereNotNull('section_id')->whereNull('archived_at');

        if ($this->isCoordinator()) {
            return $query;
        }
        if ($this->isHead()) {
            // Asked for more than once per page (menu badge + team list): look the sections up once.
            $this->headSectionIds ??= $this->headSections()->pluck('sections.id')->all();

            return $query->whereIn('section_id', $this->headSectionIds);
        }

        return $query->whereRaw('1 = 0');
    }

    /** May this person confirm (or turn away) the scholar? */
    public function canManageScholar(User $scholar): bool
    {
        return $scholar->isScholar()
            && $scholar->section_id
            && $this->managedScholars()->whereKey($scholar->id)->exists();
    }

    /** May this person see the scholar's records? Only once the scholar is confirmed in their section. */
    public function canViewScholar(User $scholar): bool
    {
        // The coordinator can open any scholar, also waiting or archived ones, to manage them.
        if ($this->isCoordinator()) {
            return $scholar->isScholar();
        }

        return $this->canManageScholar($scholar) && $scholar->section_confirmed_at !== null;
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
        return $this->hasMany(DutySchedule::class)->orderBy('day')->orderBy('time_in');
    }

    /**
     * Duty days only, each with its duty times in order:
     * [isoDay => [['in' => '08:00', 'out' => '10:00'], ['in' => '16:00', 'out' => '18:00']]]
     */
    public function scheduleMap(): array
    {
        return $this->dutySchedules
            ->groupBy('day')
            ->map(fn ($times) => $times->map(fn (DutySchedule $s) => ['in' => $s->time_in, 'out' => $s->time_out])->values()->all())
            ->all();
    }
}
