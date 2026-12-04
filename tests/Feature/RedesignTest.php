<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RedesignTest extends TestCase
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

    public function test_student_can_log_in_with_student_number(): void
    {
        $student = $this->user('student', ['student_number' => '2023-00555-CL-0']);

        $this->post('/login', ['email' => '2023-00555-cl-0', 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $this->assertAuthenticatedAs($student);
    }

    public function test_wrong_student_number_is_rejected(): void
    {
        $this->user('student', ['student_number' => '2023-00555-CL-0']);

        $this->post('/login', ['email' => '2023-00556-CL-0', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_event_details_show_check_in_times(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner, ['starts_at' => now()->setTime(9, 0), 'ends_at' => now()->setTime(12, 0)]);

        $this->actingAs($this->user('student'))->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('8:30 AM')   // check-in opens 30 minutes before
            ->assertSee('9:15 AM');  // late after 15 minutes
    }

    public function test_student_cannot_open_event_for_other_year(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner, ['target_year_levels' => [1]]);

        $this->actingAs($this->user('student'))->get(route('events.show', $event))->assertNotFound();
    }

    public function test_gate_staff_student_can_open_event_outside_audience(): void
    {
        $owner = $this->user('organizer');
        $event = $this->event($owner, ['target_year_levels' => [1]]);
        $staff = $this->user('student');
        $event->staff()->attach($staff->id);

        $this->actingAs($staff)->get(route('events.show', $event))->assertOk()->assertSee('Open scanner');
    }

    public function test_events_search_filters_by_title(): void
    {
        $owner = $this->user('organizer');
        $this->event($owner, ['title' => 'Cybersecurity Talk']);
        $this->event($owner, ['title' => 'Sports Fest']);

        $this->actingAs($owner)->get(route('events.index', ['q' => 'cyber']))
            ->assertOk()
            ->assertSee('Cybersecurity Talk')
            ->assertDontSee('Sports Fest');
    }

    public function test_dashboards_render_for_each_role(): void
    {
        $owner = $this->user('organizer');
        $this->event($owner);

        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('A pulse on campus.');
        $this->actingAs($this->user('admin'))->get('/dashboard')->assertOk()->assertSee('Attendance per event');
        $this->actingAs($this->user('student'))->get('/dashboard')->assertOk()->assertSee('Your campus pass');
    }

    public function test_logged_in_pages_are_not_cached_by_the_browser(): void
    {
        $this->actingAs($this->user('student'))->get('/dashboard')
            ->assertOk()
            ->assertHeader('Pragma', 'no-cache');

        $this->assertStringContainsString('no-store', $this->get('/dashboard')->headers->get('Cache-Control'));
    }
}
