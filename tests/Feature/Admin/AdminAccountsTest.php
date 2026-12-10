<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Auth\Login;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_students_cannot_read_or_manage_admin_accounts(): void
    {
        $admin = Admin::factory()->create();
        $routes = [
            ['GET', route('admin.accounts')],
            ['GET', route('admin.accounts.create')],
            ['POST', route('admin.accounts.store')],
            ['GET', route('admin.accounts.edit', $admin)],
            ['PATCH', route('admin.accounts.update', $admin)],
            ['PATCH', route('admin.accounts.password.update', $admin)],
            ['GET', route('admin.settings')],
            ['PATCH', route('admin.settings.update')],
            ['PATCH', route('admin.settings.password.update')],
        ];

        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('admin.login'));
        }

        $this->actingAs(User::factory()->create(), 'web');

        foreach ($routes as [$method, $url]) {
            $this->call($method, $url)->assertRedirect(route('admin.login'));
        }
    }

    public function test_an_admin_can_create_an_account_and_the_new_admin_can_sign_in(): void
    {
        $admin = Admin::factory()->create();
        User::factory()->create(['email' => 'new-admin@example.com']);
        $this->actingAs($admin, 'admin');

        $this->get(route('admin.accounts.create'))->assertOk()
            ->assertSee('action="'.route('admin.accounts.store').'"', false);

        $this->post(route('admin.accounts.store'), [
            'name' => 'New Administrator',
            'email' => ' New-Admin@Example.com ',
            'password' => 'a-new-password',
            'password_confirmation' => 'a-new-password',
        ])->assertRedirect(route('admin.accounts'));

        $created = Admin::where('email', 'new-admin@example.com')->sole();

        $this->get(route('admin.accounts'))
            ->assertOk()
            ->assertSee([$admin->email, $created->name, $created->email])
            ->assertDontSee($created->password);

        $this->post(route('admin.logout'));

        Livewire::test(Login::class)
            ->set('email', $created->email)
            ->set('password', 'a-new-password')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticatedAs($created, 'admin');
    }

    public function test_an_admin_can_update_another_admins_profile_and_password(): void
    {
        $admin = Admin::factory()->create();
        $other = Admin::factory()->create();
        $oldRememberToken = $other->getRememberToken();
        $edit = route('admin.accounts.edit', $other);
        $this->actingAs($admin, 'admin');

        $this->get($edit)->assertOk()->assertSee($other->email)->assertDontSee('name="current_password"', false);

        $this->patch(route('admin.accounts.update', $other), [
            'name' => 'Updated Name',
            'email' => ' Updated@Example.com ',
            'password' => 'ignored-password',
        ])->assertRedirect($edit);

        $this->assertSame('Updated Name', $other->refresh()->name);
        $this->assertSame('updated@example.com', $other->email);
        $this->assertTrue(Hash::check('password', $other->password));

        $this->patch(route('admin.accounts.password.update', $other), [
            'password' => 'replacement-password',
            'password_confirmation' => 'replacement-password',
        ])->assertRedirect($edit);

        $this->assertTrue(Hash::check('replacement-password', $other->refresh()->password));
        $this->assertFalse(Hash::check('password', $other->password));
        $this->assertNotSame($oldRememberToken, $other->getRememberToken());
        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
        $this->assertAuthenticatedAs($admin, 'admin');
    }

    public function test_an_admin_can_update_their_own_profile_from_settings(): void
    {
        $admin = Admin::factory()->create(['email' => 'me@example.com']);
        $settings = route('admin.settings');
        $this->actingAs($admin, 'admin');

        $this->get($settings)->assertOk()->assertSee($admin->email)
            ->assertSee('action="'.route('admin.settings.update').'"', false)
            ->assertSee('action="'.route('admin.settings.password.update').'"', false);
        $this->get(route('admin.accounts.edit', $admin))->assertRedirect($settings);

        $this->post(route('admin.settings.update'), [
            '_method' => 'PATCH',
            'name' => 'My New Name',
            'email' => ' ME@Example.com ',
        ])->assertRedirect($settings);

        $this->assertSame('My New Name', $admin->refresh()->name);
        $this->assertSame('me@example.com', $admin->email);

        $this->patch(route('admin.settings.update'), [
            'name' => $admin->name,
            'email' => 'my-new-email@example.com',
        ])->assertRedirect($settings);

        $this->get($settings)->assertOk()->assertSee('my-new-email@example.com');
    }

    public function test_both_routes_require_the_admins_current_password_for_self_changes(): void
    {
        $admin = Admin::factory()->create(['password' => 'admin-current-password']);
        $student = User::factory()->create();
        $this->actingAs($admin, 'admin')->actingAs($student, 'web');

        $data = ['password' => 'new-admin-password', 'password_confirmation' => 'new-admin-password'];

        $this->patch(route('admin.accounts.password.update', $admin), $data)
            ->assertSessionHasErrors('current_password');

        $this->patch(route('admin.settings.password.update'), $data + ['current_password' => 'password'])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('admin-current-password', $admin->refresh()->password));

        $this->patch(route('admin.settings.password.update'), $data + ['current_password' => 'admin-current-password'])
            ->assertRedirect(route('admin.settings'))
            ->assertSessionHas('passwordStatus');

        $this->assertTrue(Hash::check('new-admin-password', $admin->refresh()->password));
        $this->assertTrue(Hash::check('password', $student->refresh()->password));
        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertAuthenticatedAs($student, 'web');
    }

    public function test_admin_emails_are_unique_and_passwords_require_confirmation(): void
    {
        $admin = Admin::factory()->create(['email' => 'taken@example.com']);
        $other = Admin::factory()->create();
        $this->actingAs($admin, 'admin');

        $this->from(route('admin.accounts.create'))->post(route('admin.accounts.store'), [
            'name' => 'Duplicate',
            'email' => ' TAKEN@Example.com ',
            'password' => 'new-password',
            'password_confirmation' => 'different-password',
        ])->assertSessionHasErrors(['email', 'password'])
            ->assertSessionMissing('_old_input.password')
            ->assertSessionMissing('_old_input.password_confirmation');

        $this->assertDatabaseCount('admins', 2);

        $this->patch(route('admin.accounts.update', $other), [
            'name' => $other->name,
            'email' => 'TAKEN@example.com',
        ])->assertSessionHasErrors('email');

        $this->assertSame($other->getOriginal('email'), $other->fresh()->email);
    }

    public function test_passwords_beyond_the_bcrypt_byte_limit_are_rejected(): void
    {
        config(['hashing.driver' => 'bcrypt']);

        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin');
        $password = str_repeat('ї', 37);

        $this->post(route('admin.settings.password.update'), [
            '_method' => 'PATCH',
            'current_password' => 'password',
            'password' => $password,
            'password_confirmation' => $password,
        ])->assertSessionHasErrors('password');

        $this->assertTrue(Hash::check('password', $admin->refresh()->password));
    }
}
