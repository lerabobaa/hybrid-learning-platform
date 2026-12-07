<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Auth\Login;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_page_is_displayed(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSeeLivewire(Login::class);
    }

    public function test_admins_can_log_in(): void
    {
        $admin = Admin::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $admin->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertGuest('web');
        $this->assertNotNull($admin->refresh()->last_login_at);
    }

    public function test_student_credentials_do_not_work_on_the_admin_login(): void
    {
        $user = User::factory()->create();

        Livewire::test(Login::class)
            ->set('email', $user->email)
            ->set('password', 'password')
            ->call('login')
            ->assertHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_admin_pages_redirect_guests_to_the_admin_login(): void
    {
        foreach (['admin.dashboard', 'admin.students', 'admin.settings'] as $route) {
            $this->get(route($route))->assertRedirect(route('admin.login'));
        }
    }

    public function test_students_cannot_access_admin_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_logged_in_admins_are_redirected_from_the_admin_login(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->get(route('admin.login'))
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_there_is_no_admin_registration_route(): void
    {
        $this->assertFalse(Route::has('admin.register'));

        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register')->assertNotFound();
    }

    public function test_admins_can_log_out(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin')
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('admin');
    }

    public function test_admin_logout_keeps_a_student_session_in_the_same_browser(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->actingAs(Admin::factory()->create(), 'admin')
            ->post(route('admin.logout'));

        $this->assertGuest('admin');
        $this->assertAuthenticatedAs($user, 'web');
    }
}
