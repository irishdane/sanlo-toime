<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            // Scholars belong to a section; the 10 sections are added by a migration.
            'section_id' => fn () => \App\Models\Section::query()->orderBy('id')->value('id'),
        ];
    }

    /** A scholar whose head librarian has confirmed them. */
    public function confirmed(): static
    {
        return $this->state(fn () => ['section_confirmed_at' => now(), 'schedule_set_at' => now()]);
    }

    public function head(): static
    {
        return $this->state(fn () => ['role' => \App\Models\User::ROLE_HEAD, 'section_id' => null, 'schedule_set_at' => now()]);
    }

    public function coordinator(): static
    {
        return $this->state(fn () => ['role' => \App\Models\User::ROLE_COORDINATOR, 'section_id' => null, 'schedule_set_at' => now()]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
