<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_be_created_from_the_console(): void
    {
        $this->artisan('admin:create', [
            '--name' => 'Site Admin',
            '--email' => 'Admin@Example.com',
            '--password' => 'secret-password',
        ])->assertSuccessful();

        $admin = Admin::firstWhere('email', 'admin@example.com');

        $this->assertNotNull($admin);
        $this->assertSame('Site Admin', $admin->name);
        $this->assertTrue(Hash::check('secret-password', $admin->password));
    }

    public function test_admin_can_be_created_interactively(): void
    {
        $this->artisan('admin:create')
            ->expectsQuestion('Name', 'Site Admin')
            ->expectsQuestion('Email address', 'admin@example.com')
            ->expectsQuestion('Password', 'secret-password')
            ->expectsQuestion('Confirm password', 'secret-password')
            ->assertSuccessful();

        $this->assertDatabaseHas('admins', ['email' => 'admin@example.com']);
    }

    public function test_duplicate_or_invalid_data_is_rejected(): void
    {
        Admin::factory()->create(['email' => 'admin@example.com']);

        $this->artisan('admin:create', [
            '--name' => 'Another Admin',
            '--email' => 'admin@example.com',
            '--password' => 'short',
        ])->assertFailed();

        $this->assertSame(1, Admin::count());
    }
}
