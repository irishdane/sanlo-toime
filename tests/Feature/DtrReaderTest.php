<?php

namespace Tests\Feature;

use App\Models\DtrEntry;
use App\Models\User;
use App\Support\DtrSummary;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DtrReaderTest extends TestCase
{
    use RefreshDatabase;

    /** A real (tiny) PNG, so the image check runs without the GD extension. */
    private function photo(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        ));
    }

    private function scholar(): User
    {
        $user = User::factory()->create(['schedule_set_at' => now()]);
        $user->dutySchedules()->create(['day' => 1, 'time_in' => '08:00', 'time_out' => '12:00']);

        return $user;
    }

    /** What Gemini would answer for the sample December sheet (Interactions API shape). */
    private function fakeGemini(array $payload, int $status = 200): void
    {
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'object' => 'interaction',
            'status' => 'completed',
            'steps' => [['type' => 'model_output', 'content' => [['type' => 'text', 'text' => json_encode($payload)]]]],
        ], $status)]);
    }

    public function test_reads_handwritten_sheet_into_clean_rows(): void
    {
        config(['services.gemini.key' => 'test-key']);
        $this->fakeGemini(['month' => 12, 'year' => 2026, 'rows' => [
            ['day' => 1, 'time_in' => '10:46', 'time_out' => '4:00', 'note' => '', 'kind' => 'worked'],
            ['day' => 2, 'time_in' => '12:00', 'time_out' => '2:00', 'note' => 'WFH', 'kind' => 'holiday'], // has times → worked
            ['day' => 8, 'time_in' => '', 'time_out' => '', 'note' => 'Holiday', 'kind' => 'holiday'],
            ['day' => 6, 'time_in' => '', 'time_out' => '', 'note' => '', 'kind' => 'worked'],            // blank → dropped
            ['day' => 40, 'time_in' => '7:00', 'time_out' => '9:00', 'note' => '', 'kind' => 'worked'],   // impossible day
            ['day' => 11, 'time_in' => '9:12', 'time_out' => 'DROP TABLE', 'note' => '<b>x</b>', 'kind' => 'hacked'],
        ]]);

        $res = $this->actingAs($this->scholar())->post(route('entries.read'), [
            'image' => $this->photo('dtr.jpg'),
        ], ['Accept' => 'application/json']);

        $res->assertOk()->assertJson(['month' => 12, 'year' => 2026]);
        $rows = collect($res->json('rows'))->keyBy('day');
        $this->assertSame([1, 2, 8, 11], $rows->keys()->all());
        $this->assertSame('worked', $rows[2]['kind']);
        $this->assertSame('WFH', $rows[2]['note']);
        $this->assertSame('holiday', $rows[8]['kind']);
        $this->assertSame('', $rows[11]['time_out']);
        $this->assertSame('x', $rows[11]['note']);
        $this->assertSame('worked', $rows[11]['kind']);

        Http::assertSent(fn ($req) => $req->hasHeader('x-goog-api-key', 'test-key')
            && $req['input'][1]['type'] === 'image'
            && $req['model'] === config('services.gemini.model'));
    }

    public function test_tolerates_fenced_json_reply(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['*' => Http::response(['steps' => [['type' => 'model_output', 'content' => [
            ['type' => 'text', 'text' => "```json\n{\"month\":0,\"year\":0,\"rows\":[{\"day\":4,\"time_in\":\"7:58\",\"time_out\":\"12:00\",\"note\":\"\",\"kind\":\"worked\"}]}\n```"],
        ]]]])]);

        $this->actingAs($this->scholar())->post(route('entries.read'), ['image' => $this->photo('d.png')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('rows.0.day', 4)->assertJsonPath('rows.0.time_in', '7:58');
    }

    public function test_without_key_the_page_falls_back_to_basic_reader(): void
    {
        config(['services.gemini.key' => null]);
        Http::fake();

        $this->actingAs($this->scholar())->post(route('entries.read'), ['image' => $this->photo('d.jpg')], ['Accept' => 'application/json'])
            ->assertStatus(503)->assertJson(['fallback' => true]);
        Http::assertNothingSent();
    }

    public function test_quota_error_is_explained(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota']], 429)]);

        $this->actingAs($this->scholar())->post(route('entries.read'), ['image' => $this->photo('d.jpg')], ['Accept' => 'application/json'])
            ->assertStatus(502)->assertJsonFragment(['message' => "The free AI reader is busy or has reached today's limit. Try again later, or type the days."]);
    }

    public function test_daily_limit_per_scholar(): void
    {
        config(['services.gemini.key' => 'test-key', 'services.gemini.daily_limit' => 2]);
        $this->fakeGemini(['month' => 0, 'year' => 0, 'rows' => []]);
        $user = $this->scholar();
        $send = fn () => $this->actingAs($user)->post(route('entries.read'), ['image' => $this->photo('d.jpg')], ['Accept' => 'application/json']);

        $send()->assertOk();
        $send()->assertOk();
        $send()->assertStatus(429);
    }

    public function test_rejects_non_images_and_guests(): void
    {
        config(['services.gemini.key' => 'test-key']);
        Http::fake();

        $this->post(route('entries.read'), [], ['Accept' => 'application/json'])->assertUnauthorized();
        $this->actingAs($this->scholar())->post(route('entries.read'), [
            'image' => UploadedFile::fake()->create('evil.php', 10, 'application/x-php'),
        ], ['Accept' => 'application/json'])->assertStatus(422);
        Http::assertNothingSent();
    }

    public function test_holiday_counts_neither_present_nor_absent(): void
    {
        $user = $this->scholar();
        $this->actingAs($user)->post(route('entries.store'), ['rows' => [
            ['date' => '2026-12-07', 'status' => 'regular', 'sched_in' => '08:00', 'sched_out' => '12:00', 'time_in' => '08:10', 'time_out' => '12:00'],
            ['date' => '2026-12-08', 'status' => 'holiday', 'sched_in' => '08:00', 'sched_out' => '12:00', 'time_in' => '08:00', 'time_out' => '12:00'],
        ]])->assertRedirect();

        $holiday = DtrEntry::where('date', '2026-12-08')->first();
        $this->assertNull($holiday->time_in);
        $this->assertSame(0, $holiday->late_minutes);

        $s = DtrSummary::from($user->dtrEntries()->get());
        $this->assertSame(1, $s['total_days']);
        $this->assertSame(1, $s['present']);
        $this->assertSame(0, $s['absent']);
        $this->assertSame(1, $s['holiday']);
        $this->assertSame(10, $s['late_minutes']);
    }
}
