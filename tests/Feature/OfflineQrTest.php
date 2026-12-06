<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use App\Support\QrToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfflineQrTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_code_made_the_same_way_as_the_phone_is_accepted(): void
    {
        $owner = $this->user('organizer');
        $student = $this->user('student');
        $event = $this->liveEvent($owner);

        // Exactly what campus-qr.js does on the phone: userId.step.HMAC(key, "userId.step")
        $step = intdiv(now()->timestamp, 30);
        $code = "{$student->id}.{$step}.".substr(hash_hmac('sha256', "{$student->id}.{$step}", $student->qrSecret()), 0, 16);

        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $code])->assertOk();
    }

    public function test_old_fake_and_reused_codes_are_rejected(): void
    {
        $owner = $this->user('organizer');
        $student = $this->user('student');
        $event = $this->liveEvent($owner);

        $old = QrToken::make($student, QrToken::currentStep() - 10); // 5 minutes old
        $fake = "{$student->id}.".QrToken::currentStep().'.0000000000000000';

        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $old])->assertStatus(422);
        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $fake])->assertStatus(422);

        $good = QrToken::make($student);
        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $good])->assertOk();
        $this->actingAs($owner)->postJson(route('events.scan.store', $event), ['token' => $good])
            ->assertStatus(422)->assertJsonPath('message', 'This code was already used.');
    }

    public function test_reset_key_stops_the_old_phone(): void
    {
        $student = $this->user('student');
        $oldCode = QrToken::make($student);

        $this->actingAs($student)->post(route('my-qr.reset'))->assertSessionHas('success');

        $this->assertNull(QrToken::resolve($oldCode));
        $this->assertNotNull(QrToken::resolve(QrToken::make($student->fresh())));
    }

    public function test_key_is_stored_encrypted_and_never_in_the_api(): void
    {
        $student = $this->user('student');
        $secret = $student->qrSecret();

        $this->assertNotSame($secret, $student->getRawOriginal('qr_secret'));
        $this->withToken($student->createToken('t')->plainTextToken)->getJson('/api/me')->assertJsonMissing(['qr_secret' => $secret]);
    }

    public function test_offline_page_opens_without_login_and_has_no_student_data(): void
    {
        $this->get('/offline-qr')->assertOk()->assertSee('Offline')->assertDontSee('qr_secret');
    }
}
