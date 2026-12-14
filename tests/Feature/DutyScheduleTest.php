<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DutyScheduleTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_does_not_ask_for_schedule_and_goes_to_setup(): void
    {
        $this->post('/register', [
            'name' => 'New Scholar',
            'email' => 'new@example.com',
            'section_id' => 1,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('schedule.edit'));

        $this->assertNull(User::first()->schedule_set_at);
    }

    public function test_pages_wait_until_schedule_is_set(): void
    {
        $user = User::factory()->create(['schedule_set_at' => null]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('schedule.edit'));
        $this->actingAs($user)->get('/dtr/new')->assertRedirect(route('schedule.edit'));
        $this->actingAs($user)->get('/schedule')->assertOk();
    }

    public function test_mon_to_sat_schedule_with_different_saturday_time(): void
    {
        $user = User::factory()->create(['schedule_set_at' => null]);
        $days = [];
        foreach (range(1, 7) as $d) {
            $days[$d] = ['duty' => $d <= 6 ? '1' : '0', 'times' => [['in' => $d === 6 ? '13:00' : '08:00', 'out' => '17:00']]];
        }

        $this->actingAs($user)->put('/schedule', ['days' => $days])->assertRedirect(route('dashboard'));

        $map = $user->fresh()->scheduleMap();
        $this->assertSame([1, 2, 3, 4, 5, 6], array_keys($map));
        $this->assertSame([['in' => '13:00', 'out' => '17:00']], $map[6]);
        $this->assertNotNull($user->fresh()->schedule_set_at);
        $this->actingAs($user)->get('/dashboard')->assertOk();
    }

    public function test_no_duty_at_all_is_allowed(): void
    {
        $user = User::factory()->create(['schedule_set_at' => null]);
        $days = array_fill_keys(range(1, 7), ['duty' => '0']);

        $this->actingAs($user)->put('/schedule', ['days' => $days])->assertRedirect(route('dashboard'));

        $this->assertSame([], $user->fresh()->scheduleMap());
        $this->actingAs($user)->get('/dtr/new')->assertOk();
    }

    public function test_duty_day_needs_valid_times(): void
    {
        $user = User::factory()->create(['schedule_set_at' => null]);

        $this->actingAs($user)->from('/schedule')
            ->put('/schedule', ['days' => [1 => ['duty' => '1', 'times' => [['in' => '', 'out' => '']]]]])
            ->assertSessionHasErrors('days.1.times.0.in');

        $this->actingAs($user)->from('/schedule')
            ->put('/schedule', ['days' => [1 => ['duty' => '1', 'times' => [['in' => '17:00', 'out' => '08:00']]]]])
            ->assertSessionHasErrors('days.1.times.0.out');

        $this->assertNull($user->fresh()->schedule_set_at);
    }
}
