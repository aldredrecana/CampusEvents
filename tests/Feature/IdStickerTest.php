<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Support\IdSticker;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdStickerTest extends TestCase
{
    use RefreshDatabase;

    private FilesystemAdapter $disk;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disk = Storage::fake(config('campus.photo_disk')); // photos go to a fake disk during tests
    }

    private function user(string $role): User
    {
        $u = User::factory()->create(['student_number' => fake()->unique()->numerify('2023-#####-CL-0'), 'course' => 'BSIT', 'year_level' => 3, 'section' => '1']);
        $u->role = $role;
        $u->save();

        return $u;
    }

    private function liveEvent(User $owner): Event
    {
        return Event::create(['title' => 'Assembly', 'venue' => 'Gym', 'created_by' => $owner->id,
            'starts_at' => now()->subMinutes(5), 'ends_at' => now()->addHour(), 'grace_minutes' => 15]);
    }

    public function test_scanning_a_sticker_shows_the_photo_first_then_staff_confirm(): void
    {
        $owner = $this->user('organizer');
        $student = $this->user('student');
        $event = $this->liveEvent($owner);
        $this->actingAs($student)->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('me.jpg')]);
        $sticker = IdSticker::make($student->fresh());

        // Step 1: scan = photo card, nothing saved yet
        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $sticker])
            ->assertOk()
            ->assertJsonPath('verify', true)
            ->assertJsonPath('name', $student->name)
            ->assertJson(['photo_url' => $student->fresh()->photoUrl()]);
        $this->assertDatabaseCount('attendances', 0);

        // Step 2: staff confirm
        $this->actingAs($owner)->postJson(route('events.id.confirm', $event), ['token' => $sticker])
            ->assertOk()->assertJsonPath('status', 'present');
        $this->assertDatabaseHas('attendances', ['user_id' => $student->id, 'source' => 'id', 'scanned_by' => $owner->id]);

        // Scanning again just says "already checked in"
        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $sticker])
            ->assertOk()->assertJsonPath('repeat', true);
    }

    public function test_photo_mismatch_is_logged_and_not_checked_in(): void
    {
        $owner = $this->user('organizer');
        $student = $this->user('student');
        $event = $this->liveEvent($owner);

        $this->actingAs($owner)->postJson(route('events.id.reject', $event), ['token' => IdSticker::make($student)])->assertOk();

        $this->assertDatabaseCount('attendances', 0);
        $this->assertDatabaseHas('activity_logs', ['action' => 'checkin.rejected', 'target_user_id' => $student->id]);
    }

    public function test_homemade_stickers_and_other_events_are_rejected(): void
    {
        $owner = $this->user('organizer');
        $student = $this->user('student');
        $event = $this->liveEvent($owner);
        $year1 = $this->event1stYears($owner);

        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => "CEID.{$student->id}.000000000000"])
            ->assertStatus(422)->assertJsonPath('message', 'This ID sticker is not valid. Use manual check-in.');

        $this->actingAs($owner)->postJson(route('events.scan.store', $year1), ['token' => IdSticker::make($student)])
            ->assertForbidden();
    }

    public function test_student_uploads_photo_once_and_admin_can_replace_it(): void
    {
        $student = $this->user('student');
        $admin = $this->user('admin');

        $this->actingAs($student)->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('a.jpg')])->assertSessionHasNoErrors();
        $first = $student->fresh()->photo_path;
        $this->disk->assertExists($first);

        $this->actingAs($student)->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasErrors('photo');
        $this->assertSame($first, $student->fresh()->photo_path);

        $this->actingAs($admin)->post(route('admin.users.photo', $student), ['photo' => UploadedFile::fake()->image('c.jpg')])->assertSessionHas('success');
        $this->assertNotSame($first, $student->fresh()->photo_path);
        $this->disk->assertMissing($first);
        $this->assertDatabaseHas('activity_logs', ['action' => 'photo.updated', 'target_user_id' => $student->id]);
    }

    public function test_only_the_student_staff_and_organizers_can_see_a_photo(): void
    {
        $student = $this->user('student');
        $classmate = $this->user('student');
        $this->actingAs($student)->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('a.jpg')]);
        $url = $student->fresh()->photoUrl();

        $this->actingAs($student)->get($url)->assertOk();
        $this->actingAs($this->user('organizer'))->get($url)->assertOk();
        $this->actingAs($classmate)->get($url)->assertForbidden();
    }

    public function test_sticker_pages_open(): void
    {
        $student = $this->user('student');

        $this->actingAs($student)->get(route('id-sticker'))->assertOk()->assertSee(IdSticker::make($student));
        $this->actingAs($this->user('admin'))->get(route('admin.id-stickers', ['course' => 'BSIT']))->assertOk()->assertSee($student->name);
        $this->actingAs($this->user('organizer'))->get(route('admin.id-stickers'))->assertForbidden();
    }

    public function test_api_can_confirm_an_id_sticker(): void
    {
        $owner = $this->user('organizer');
        $student = $this->user('student');
        $event = $this->liveEvent($owner);
        $token = $owner->createToken('scanner')->plainTextToken;
        $sticker = IdSticker::make($student);

        $this->withToken($token)->postJson("/api/events/{$event->id}/scan", ['token' => $sticker])->assertJsonPath('verify', true);
        $this->withToken($token)->postJson("/api/events/{$event->id}/id-check/confirm", ['token' => $sticker])->assertOk();
        $this->assertDatabaseHas('attendances', ['user_id' => $student->id, 'source' => 'id']);
    }

    public function test_deleting_an_account_also_deletes_the_photo(): void
    {
        $student = $this->user('student');
        $this->actingAs($student)->post(route('profile.photo'), ['photo' => UploadedFile::fake()->image('a.jpg')]);
        $path = $student->fresh()->photo_path;

        $this->actingAs($student)->delete(route('profile.destroy'), ['password' => 'password']);

        $this->disk->assertMissing($path);
    }

    private function event1stYears(User $owner): Event
    {
        return Event::create(['title' => 'Freshmen', 'venue' => 'Court', 'created_by' => $owner->id, 'target_year_levels' => [1],
            'starts_at' => now()->subMinutes(5), 'ends_at' => now()->addHour(), 'grace_minutes' => 15]);
    }
}
