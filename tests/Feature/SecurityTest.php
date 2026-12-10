<?php

namespace Tests\Feature;

use App\Models\DtrEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_pages_send_security_headers(): void
    {
        $response = $this->get('/login')->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
    }

    public function test_login_locks_after_five_wrong_passwords(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);

        foreach (range(1, 5) as $_) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong-guess1']);
        }

        // Even the correct password is refused while locked.
        $this->post('/login', ['email' => $user->email, 'password' => 'secret123'])
            ->assertSessionHasErrors('email');
        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    public function test_weak_passwords_are_rejected(): void
    {
        foreach (['short1', 'onlyletters', '12345678'] as $weak) {
            $this->post('/register', [
                'name' => 'Weak', 'email' => "weak{$weak}@example.com",
                'password' => $weak, 'password_confirmation' => $weak,
            ])->assertSessionHasErrors('password');
        }
        $this->assertDatabaseCount('users', 0);
    }

    public function test_scholars_cannot_touch_each_others_records(): void
    {
        $owner = User::factory()->create(['schedule_set_at' => now()]);
        $other = User::factory()->create(['schedule_set_at' => now()]);
        $entry = DtrEntry::create(['user_id' => $owner->id, 'date' => '2026-12-01', 'status' => 'regular']);

        $this->actingAs($other)->get("/dtr/{$entry->id}/edit")->assertForbidden();
        $this->actingAs($other)->delete("/dtr/{$entry->id}")->assertForbidden();
        $this->assertDatabaseHas('dtr_entries', ['id' => $entry->id]);
    }

    public function test_demo_account_is_not_seeded_in_production(): void
    {
        $this->app['env'] = 'production';
        (new \Database\Seeders\DatabaseSeeder)->run();

        $this->assertDatabaseMissing('users', ['email' => 'scholar@example.com']);
    }
}
