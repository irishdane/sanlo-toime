<?php

namespace Tests\Feature;

use App\Models\DtrEntry;
use App\Models\DtrUpload;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SectionsAndRolesTest extends TestCase
{
    use RefreshDatabase;

    private Section $music;

    private Section $serials;

    protected function setUp(): void
    {
        parent::setUp();
        $this->music = Section::where('name', 'Music Section')->firstOrFail();
        $this->serials = Section::where('name', 'Serials')->firstOrFail();
    }

    private function makeHead(Section ...$sections): User
    {
        $head = User::factory()->head()->create();
        $head->headSections()->sync(collect($sections)->pluck('id'));

        return $head;
    }

    private function scholar(Section $section, bool $confirmed = true): User
    {
        return User::factory()->create([
            'section_id' => $section->id,
            'schedule_set_at' => now(),
            'section_confirmed_at' => $confirmed ? now() : null,
        ]);
    }

    public function test_the_ten_sections_exist(): void
    {
        $this->assertSame(10, Section::count());
        $this->assertDatabaseHas('sections', ['name' => "Reader's Information Services"]);
    }

    public function test_sign_up_requires_a_section_and_cannot_choose_a_role(): void
    {
        $this->post('/register', [
            'name' => 'No Section', 'email' => 'a@example.com',
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('section_id');

        $this->post('/register', [
            'name' => 'Sneaky', 'email' => 'b@example.com', 'section_id' => $this->music->id,
            'role' => 'coordinator', 'section_confirmed_at' => now()->toDateTimeString(),
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertRedirect(route('schedule.edit'));

        $user = User::where('email', 'b@example.com')->first();
        $this->assertSame('scholar', $user->role);
        $this->assertSame($this->music->id, $user->section_id);
        $this->assertNull($user->section_confirmed_at);
    }

    public function test_older_scholars_without_a_section_are_asked_to_choose_one(): void
    {
        $user = User::factory()->create(['schedule_set_at' => now(), 'section_id' => null]);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('profile'));

        $this->actingAs($user)->put('/profile', ['name' => $user->name, 'section_id' => $this->music->id])->assertRedirect();
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('Waiting for the Head Librarian');
    }

    public function test_changing_section_needs_confirmation_again(): void
    {
        $user = $this->scholar($this->music);

        $this->actingAs($user)->put('/profile', ['name' => $user->name, 'section_id' => $this->serials->id]);

        $user->refresh();
        $this->assertSame($this->serials->id, $user->section_id);
        $this->assertNull($user->section_confirmed_at);
    }

    public function test_head_sees_only_their_section_and_confirms(): void
    {
        $head = $this->makeHead($this->music);
        $mine = $this->scholar($this->music, confirmed: false);
        $other = $this->scholar($this->serials, confirmed: false);

        $this->actingAs($head)->get('/team')->assertOk()
            ->assertSee($mine->name)->assertDontSee($other->name);

        // Not yet confirmed: no access to records.
        $this->actingAs($head)->get(route('team.scholar', $mine))->assertForbidden();

        $this->actingAs($head)->post(route('team.confirm', $other))->assertForbidden();
        $this->assertNull($other->fresh()->section_confirmed_at);

        $this->actingAs($head)->post(route('team.confirm', $mine))->assertRedirect();
        $this->assertNotNull($mine->fresh()->section_confirmed_at);

        $this->actingAs($head)->get(route('team.scholar', $mine))->assertOk()->assertSee($mine->name);
    }

    public function test_head_cannot_view_other_sections_records_or_scans(): void
    {
        $head = $this->makeHead($this->music);
        $other = $this->scholar($this->serials);
        $upload = DtrUpload::create(['user_id' => $other->id, 'path' => 'dtr/x.png', 'original_name' => 'x.png']);

        $this->actingAs($head)->get(route('team.scholar', $other))->assertForbidden();
        $this->actingAs($head)->get(route('uploads.show', $upload))->assertForbidden();
    }

    public function test_head_view_is_read_only(): void
    {
        $head = $this->makeHead($this->music);
        $scholar = $this->scholar($this->music);
        $entry = DtrEntry::create(['user_id' => $scholar->id, 'date' => now()->startOfMonth()->toDateString(), 'status' => 'regular', 'time_in' => '08:00', 'time_out' => '12:00']);

        $page = $this->actingAs($head)->get(route('team.scholar', $scholar))->assertOk();
        $page->assertDontSee(route('entries.edit', $entry), false)
            ->assertDontSee(route('entries.destroy', $entry), false)
            ->assertDontSee('Add DTR</a>', false);

        // Scholar-only pages are closed to heads.
        $this->actingAs($head)->get(route('entries.edit', $entry))->assertRedirect(route('home'));
        $this->actingAs($head)->delete(route('entries.destroy', $entry))->assertRedirect(route('home'));
        $this->assertDatabaseHas('dtr_entries', ['id' => $entry->id]);
    }

    public function test_declining_sends_scholar_back_to_choose(): void
    {
        $head = $this->makeHead($this->music);
        $scholar = $this->scholar($this->music, confirmed: false);

        $this->actingAs($head)->post(route('team.decline', $scholar))->assertRedirect();
        $this->assertNull($scholar->fresh()->section_id);
    }

    public function test_scholars_cannot_open_staff_pages(): void
    {
        $scholar = $this->scholar($this->music);

        $this->actingAs($scholar)->get('/team')->assertRedirect(route('home'));
        $this->actingAs($scholar)->get('/heads')->assertRedirect(route('home'));
        $this->actingAs($scholar)->post(route('team.confirm', $scholar))->assertRedirect(route('home'));
        $this->assertNotNull($scholar->fresh()->section_confirmed_at);
    }

    public function test_heads_land_on_scholars_page_and_cannot_manage_heads(): void
    {
        $head = $this->makeHead($this->music);

        $this->actingAs($head)->get('/')->assertRedirect(route('team.index'));
        $this->actingAs($head)->get('/dashboard')->assertRedirect(route('home'));
        $this->actingAs($head)->get('/heads')->assertRedirect(route('home'));
    }

    public function test_coordinator_sees_every_section_and_manages_heads(): void
    {
        $coordinator = User::factory()->coordinator()->create();
        $a = $this->scholar($this->music);
        $b = $this->scholar($this->serials);

        $this->actingAs($coordinator)->get('/team')->assertOk()->assertSee($a->name)->assertSee($b->name);
        $this->actingAs($coordinator)->get(route('team.scholar', $b))->assertOk();

        $this->actingAs($coordinator)->post('/heads', [
            'name' => 'Head of Music', 'email' => 'music.head@example.com',
            'password' => 'Temporary123', 'sections' => [$this->music->id],
        ])->assertRedirect(route('heads.index'));

        $head = User::where('email', 'music.head@example.com')->first();
        $this->assertTrue($head->isHead());
        $this->assertTrue(Hash::check('Temporary123', $head->password));
        $this->assertSame([$this->music->id], $head->headSections()->pluck('sections.id')->all());

        $this->actingAs($coordinator)->put(route('heads.update', $head), [
            'name' => 'Head of Music', 'email' => 'music.head@example.com', 'sections' => [$this->music->id, $this->serials->id],
        ]);
        $this->assertCount(2, $head->headSections()->get());

        // The coordinator page can't be used to edit scholars or the coordinator.
        $this->actingAs($coordinator)->put(route('heads.update', $a), ['name' => 'x', 'email' => 'x@example.com'])->assertNotFound();
        $this->actingAs($coordinator)->delete(route('heads.destroy', $coordinator))->assertNotFound();

        $this->actingAs($coordinator)->delete(route('heads.destroy', $head))->assertRedirect();
        $this->assertModelMissing($head);
    }

    public function test_coordinator_command_needs_the_fixed_email(): void
    {
        config(['app.coordinator_email' => null]);

        $this->artisan('dtr:coordinator')->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_coordinator_command_creates_account_for_the_fixed_email(): void
    {
        config(['app.coordinator_email' => 'osa@example.com']);
        $old = User::factory()->coordinator()->create(['email' => 'old.osa@example.com']);

        $this->artisan('dtr:coordinator')
            ->expectsQuestion('Full name', 'Angelica')
            ->expectsQuestion('Password (hidden, at least 8 characters with letters and numbers)', 'Coordinator1')
            ->expectsQuestion('Type the password again', 'Coordinator1')
            ->assertSuccessful();

        $user = User::where('email', 'osa@example.com')->first();
        $this->assertTrue($user->isCoordinator());
        $this->assertTrue(Hash::check('Coordinator1', $user->password));

        // Only one coordinator at a time.
        $this->assertFalse($old->fresh()->isCoordinator());
        $this->assertSame(1, User::where('role', User::ROLE_COORDINATOR)->count());
    }

    public function test_coordinator_email_is_reserved(): void
    {
        config(['app.coordinator_email' => 'osa@example.com']);

        $this->post('/register', [
            'name' => 'Pretender', 'email' => 'OSA@example.com', 'section_id' => $this->music->id,
            'password' => 'password123', 'password_confirmation' => 'password123',
        ])->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['name' => 'Pretender']);

        $coordinator = User::factory()->coordinator()->create(['email' => 'osa@example.com']);
        $this->actingAs($coordinator)->post('/heads', [
            'name' => 'Head', 'email' => 'osa@example.com', 'password' => 'Temporary123',
        ])->assertSessionHasErrors('email');
    }

    public function test_password_change(): void
    {
        $user = User::factory()->head()->create(['password' => 'OldPassword1']);

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'wrong', 'password' => 'NewPassword1', 'password_confirmation' => 'NewPassword1',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->put(route('profile.password'), [
            'current_password' => 'OldPassword1', 'password' => 'NewPassword1', 'password_confirmation' => 'NewPassword1',
        ])->assertRedirect(route('profile'));
        $this->assertTrue(Hash::check('NewPassword1', $user->fresh()->password));
    }
}
