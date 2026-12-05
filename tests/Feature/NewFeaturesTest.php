<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\ExcuseRequest;
use App\Models\User;
use App\Support\QrToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        $u = User::factory()->create(array_merge([
            'student_number' => fake()->unique()->numerify('2023-#####-CL-0'),
            'course' => 'BSIT', 'year_level' => 3, 'section' => '1',
        ], $extra));
        $u->role = $role;
        $u->save();

        return $u;
    }

    private function event(User $owner, array $extra = []): Event
    {
        return Event::create(array_merge([
            'title' => 'IT Week Opening', 'venue' => 'Gym', 'created_by' => $owner->id,
            'starts_at' => now()->subMinutes(10), 'ends_at' => now()->addHours(2), 'grace_minutes' => 15,
        ], $extra));
    }

    private function pastEvent(User $owner): Event
    {
        return $this->event($owner, ['title' => 'Past Talk', 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHours(2)]);
    }

    private function token(User $user): string
    {
        return $user->createToken('test')->plainTextToken;
    }

    // ---------- 1. REST API ----------

    public function test_api_login_with_email_or_student_number_returns_token(): void
    {
        $student = $this->user('student', ['student_number' => '2023-00555-CL-0']);

        $this->postJson('/api/login', ['login' => '2023-00555-cl-0', 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.student_number', '2023-00555-CL-0')
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'role']]);

        $this->postJson('/api/login', ['login' => $student->email, 'password' => 'password'])->assertOk();
    }

    public function test_api_rejects_wrong_password_and_missing_token(): void
    {
        $student = $this->user('student');

        $this->postJson('/api/login', ['login' => $student->email, 'password' => 'wrong'])->assertStatus(422);
        $this->getJson('/api/events')->assertUnauthorized();
    }

    public function test_api_events_follow_the_same_visibility_rules(): void
    {
        $owner = $this->user('organizer');
        $this->event($owner, ['title' => 'For Year 3']);
        $this->event($owner, ['title' => 'For Year 1', 'target_year_levels' => [1]]);
        $student = $this->user('student');

        $this->withToken($this->token($student))->getJson('/api/events')
            ->assertOk()
            ->assertJsonFragment(['title' => 'For Year 3'])
            ->assertJsonMissing(['title' => 'For Year 1']);
    }

    public function test_api_attendance_needs_permission(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner);
        $student = $this->user('student');

        $this->withToken($this->token($student))->getJson("/api/events/{$event->id}/attendance")->assertForbidden();

        $this->app['auth']->forgetGuards();
        $this->withToken($this->token($owner))->getJson("/api/events/{$event->id}/attendance")
            ->assertOk()
            ->assertJsonPath('summary.expected', 1)
            ->assertJsonPath('students.0.status', 'Not yet in');
    }

    public function test_api_scan_records_attendance_with_the_same_rules(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner);
        $student = $this->user('student');
        $qr = QrToken::make($student);
        $token = $this->token($owner);

        $this->withToken($token)->postJson("/api/events/{$event->id}/scan", ['token' => $qr])
            ->assertOk()->assertJsonPath('status', 'present');
        $this->assertDatabaseHas('attendances', ['event_id' => $event->id, 'user_id' => $student->id, 'source' => 'qr']);

        // Same one-time rule as the website scanner
        $this->withToken($token)->postJson("/api/events/{$event->id}/scan", ['token' => $qr])->assertStatus(422);
    }

    public function test_api_logout_revokes_the_token(): void
    {
        $student = $this->user('student');
        $token = $this->token($student);

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    // ---------- 3. Printable report ----------

    public function test_organizer_can_open_printable_report_but_student_cannot(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner);

        $this->actingAs($owner)->get(route('events.report', $event))->assertOk()->assertSee('Attendance Report');
        $this->actingAs($this->user('student'))->get(route('events.report', $event))->assertForbidden();
    }

    // ---------- 4. Excuse requests ----------

    public function test_student_can_excuse_a_missed_event_and_organizer_approves(): void
    {
        $owner = $this->user('organizer');
        $event = $this->pastEvent($owner);
        $student = $this->user('student');

        $this->actingAs($student)->post(route('events.excuse.store', $event), ['reason' => 'I was sick with a fever.'])
            ->assertSessionHas('success');

        // Only one per event
        $this->actingAs($student)->post(route('events.excuse.store', $event), ['reason' => 'Trying again here.'])
            ->assertSessionHasErrors('reason');

        $excuse = ExcuseRequest::firstOrFail();
        $this->actingAs($owner)->patch(route('events.excuse.review', [$event, $excuse]), ['decision' => 'approved'])
            ->assertSessionHas('success');

        $this->assertSame('approved', $excuse->fresh()->status);
        $this->actingAs($owner)->get(route('events.report', $event))->assertSee('Excused');
        $this->assertDatabaseHas('activity_logs', ['action' => 'excuse.approved', 'target_user_id' => $student->id]);
    }

    public function test_excuse_rules(): void
    {
        $owner = $this->user('organizer');
        $future = $this->event($owner, ['title' => 'Later', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHour()]);
        $past = $this->pastEvent($owner);
        $student = $this->user('student');
        $staff = $this->user('student');
        $past->staff()->attach($staff->id);

        // Not before the event starts
        $this->actingAs($student)->post(route('events.excuse.store', $future), ['reason' => 'I will be away that day.'])
            ->assertSessionHasErrors('reason');

        // Not if you were checked in
        Attendance::create(['event_id' => $past->id, 'user_id' => $student->id, 'checked_in_at' => now(), 'status' => 'present', 'source' => 'qr']);
        $this->actingAs($student)->post(route('events.excuse.store', $past), ['reason' => 'I was there though.'])
            ->assertSessionHasErrors('reason');

        // Gate staff cannot approve excuses
        $other = $this->user('student');
        $excuse = $past->excuseRequests()->create(['user_id' => $other->id, 'reason' => 'Family emergency.']);
        $this->actingAs($staff)->patch(route('events.excuse.review', [$past, $excuse]), ['decision' => 'approved'])
            ->assertForbidden();
    }

    // ---------- 5. Activity log ----------

    public function test_undo_is_saved_in_the_activity_log_and_only_admin_sees_the_page(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner);
        $student = $this->user('student');
        $a = Attendance::create(['event_id' => $event->id, 'user_id' => $student->id, 'checked_in_at' => now(), 'status' => 'present', 'source' => 'qr']);

        $this->actingAs($owner)->delete(route('events.attendances.destroy', [$event, $a]), ['reason' => 'Wrong student scanned']);

        $log = ActivityLog::where('action', 'checkin.removed')->firstOrFail();
        $this->assertSame($owner->id, $log->user_id);
        $this->assertSame('Wrong student scanned', $log->details['reason']);

        $this->actingAs($this->user('admin'))->get(route('admin.activity'))->assertOk()->assertSee('Wrong student scanned');
        $this->actingAs($owner)->get(route('admin.activity'))->assertForbidden();
    }

    // ---------- 6. Restyled pages ----------

    public function test_restyled_pages_render(): void
    {
        $admin = $this->user('admin');
        $owner = $this->user('organizer');
        $event = $this->event($owner);

        $this->actingAs($admin)->get(route('admin.users.index'))->assertOk()->assertSee('Users');
        $this->actingAs($admin)->get(route('admin.users.edit', $owner))->assertOk();
        $this->actingAs($admin)->get(route('admin.masterlist.index'))->assertOk();
        $this->actingAs($owner)->get(route('events.archived'))->assertOk();
        $this->actingAs($owner)->get(route('events.staff', $event))->assertOk();
        $this->actingAs($owner)->get(route('profile.edit'))->assertOk();
    }
}
