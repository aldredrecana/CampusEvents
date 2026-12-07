<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeparateLoginTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        $u = User::factory()->create();
        $u->role = $role;
        $u->save();

        return $u;
    }

    public function test_each_login_page_opens(): void
    {
        $this->get('/login')->assertOk()->assertSee('Student portal');
        $this->get('/organizer/login')->assertOk()->assertSee('Organizer login');
        $this->get('/admin/login')->assertOk()->assertSee('Admin login');
    }

    public function test_each_role_logs_in_on_its_own_page(): void
    {
        foreach (['student' => '/login', 'organizer' => '/organizer/login', 'admin' => '/admin/login'] as $role => $url) {
            $user = $this->user($role);

            $this->post($url, ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);

            $this->post('/logout');
        }
    }

    public function test_wrong_login_page_is_rejected(): void
    {
        $organizer = $this->user('organizer');
        $student = $this->user('student');

        $this->post('/login', ['email' => $organizer->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This is an organizer account. Please use the Organizer login.']);
        $this->assertGuest();

        $this->post('/admin/login', ['email' => $student->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'This is a student account. Please use the Student login.']);
        $this->assertGuest();
    }

    public function test_logout_goes_back_to_your_own_login_page(): void
    {
        $this->actingAs($this->user('admin'))->post('/logout')->assertRedirect(route('admin.login'));
        $this->actingAs($this->user('organizer'))->post('/logout')->assertRedirect(route('organizer.login'));
        $this->actingAs($this->user('student'))->post('/logout')->assertRedirect(route('login'));
    }

    public function test_guests_on_admin_pages_go_to_admin_login(): void
    {
        $this->get('/admin/users')->assertRedirect(route('admin.login'));
        $this->get('/events')->assertRedirect(route('login'));
    }
}
