<?php

namespace Tests\Feature;

use App\Models\DtrEntry;
use App\Models\DtrUpload;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CoordinatorManagesAccountsTest extends TestCase
{
    use RefreshDatabase;

    private User $coordinator;

    private User $scholar;

    protected function setUp(): void
    {
        parent::setUp();
        $this->coordinator = User::factory()->coordinator()->create();
        $this->scholar = User::factory()->confirmed()->create(['password' => 'OldPassword1']);
    }

    public function test_coordinator_edits_scholar_info_and_resets_password(): void
    {
        $serials = Section::where('name', 'Serials')->first();

        $this->actingAs($this->coordinator)->put(route('scholars.update', $this->scholar), [
            'name' => 'Fixed Name', 'student_no' => '2026-12345', 'email' => 'fixed@example.com',
            'section_id' => $serials->id, 'confirmed' => '1', 'password' => 'NewPassword1',
        ])->assertRedirect();

        $s = $this->scholar->fresh();
        $this->assertSame('Fixed Name', $s->name);
        $this->assertSame('fixed@example.com', $s->email);
        $this->assertSame($serials->id, $s->section_id);
        $this->assertNotNull($s->section_confirmed_at);
        $this->assertTrue(Hash::check('NewPassword1', $s->password));

        // Blank password keeps it.
        $this->actingAs($this->coordinator)->put(route('scholars.update', $this->scholar), [
            'name' => 'Fixed Name', 'email' => 'fixed@example.com', 'section_id' => $serials->id,
        ]);
        $this->assertTrue(Hash::check('NewPassword1', $this->scholar->fresh()->password));
        $this->assertNull($this->scholar->fresh()->section_confirmed_at);
    }

    public function test_archived_scholar_cannot_sign_in_and_is_hidden_then_restored(): void
    {
        $head = User::factory()->head()->create();
        $head->headSections()->sync([$this->scholar->section_id]);

        $this->actingAs($this->coordinator)->post(route('scholars.archive', $this->scholar))->assertRedirect(route('team.index'));
        $this->assertNotNull($this->scholar->fresh()->archived_at);

        // Hidden from the head, still listed for the coordinator under Archived.
        $this->flushSession();
        $this->actingAs($head)->get('/team')->assertDontSee($this->scholar->name);
        $this->actingAs($head)->get(route('team.scholar', $this->scholar))->assertForbidden();
        $this->actingAs($this->coordinator)->get('/team')->assertSee('Archived scholars')->assertSee($this->scholar->name);

        // Can't sign in.
        auth()->logout();
        $this->post('/login', ['email' => $this->scholar->email, 'password' => 'OldPassword1'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Already signed in? Signed out on the next page.
        $this->actingAs($this->scholar->fresh())->get('/dashboard')->assertRedirect(route('login'));

        $this->actingAs($this->coordinator)->post(route('scholars.restore', $this->scholar));
        $this->assertNull($this->scholar->fresh()->archived_at);
        auth()->logout();
        $this->post('/login', ['email' => $this->scholar->email, 'password' => 'OldPassword1'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_deleting_a_scholar_removes_records_and_scans(): void
    {
        Storage::fake();
        Storage::put('dtr/scan.png', 'x');
        $upload = DtrUpload::create(['user_id' => $this->scholar->id, 'path' => 'dtr/scan.png', 'original_name' => 'scan.png']);
        DtrEntry::create(['user_id' => $this->scholar->id, 'date' => '2026-12-01', 'status' => 'regular', 'dtr_upload_id' => $upload->id]);

        $this->actingAs($this->coordinator)->delete(route('scholars.destroy', $this->scholar))->assertRedirect(route('team.index'));

        $this->assertModelMissing($this->scholar);
        $this->assertDatabaseCount('dtr_entries', 0);
        $this->assertDatabaseCount('dtr_uploads', 0);
        Storage::assertMissing('dtr/scan.png');
    }

    public function test_heads_and_scholars_cannot_manage_accounts(): void
    {
        $head = User::factory()->head()->create();
        $head->headSections()->sync([$this->scholar->section_id]);
        $other = User::factory()->confirmed()->create();

        foreach ([$head, $other] as $who) {
            $this->actingAs($who)->post(route('scholars.archive', $this->scholar))->assertRedirect(route('home'));
            $this->actingAs($who)->delete(route('scholars.destroy', $this->scholar))->assertRedirect(route('home'));
            $this->actingAs($who)->put(route('scholars.update', $this->scholar), ['name' => 'Hacked', 'email' => 'h@example.com', 'section_id' => 1])->assertRedirect(route('home'));
        }

        $s = $this->scholar->fresh();
        $this->assertNull($s->archived_at);
        $this->assertNotSame('Hacked', $s->name);
    }

    public function test_coordinator_cannot_use_scholar_actions_on_staff(): void
    {
        $head = User::factory()->head()->create();

        $this->actingAs($this->coordinator)->post(route('scholars.archive', $head))->assertNotFound();
        $this->actingAs($this->coordinator)->delete(route('scholars.destroy', $this->coordinator))->assertNotFound();
        $this->actingAs($this->coordinator)->post(route('heads.archive', $this->coordinator))->assertNotFound();
    }

    public function test_coordinator_archives_restores_and_resets_head(): void
    {
        $head = User::factory()->head()->create(['password' => 'HeadPassword1']);

        $this->actingAs($this->coordinator)->post(route('heads.archive', $head))->assertRedirect(route('heads.index'));
        $this->actingAs($this->coordinator)->get('/heads')->assertSee('Archived');
        auth()->logout();
        $this->post('/login', ['email' => $head->email, 'password' => 'HeadPassword1'])->assertSessionHasErrors('email');

        $this->actingAs($this->coordinator)->post(route('heads.restore', $head));
        $this->actingAs($this->coordinator)->put(route('heads.update', $head), [
            'name' => $head->name, 'email' => $head->email, 'password' => 'ResetPassword1',
        ]);
        $this->assertNull($head->fresh()->archived_at);
        $this->assertTrue(Hash::check('ResetPassword1', $head->fresh()->password));
    }
}
