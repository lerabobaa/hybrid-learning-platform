<?php

namespace Tests\Feature\Auth;

use App\Livewire\Auth\Register;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_is_displayed(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertSeeLivewire(Register::class);
    }

    public function test_students_can_register(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Jane Student')
            ->set('email', 'Jane@Example.com')
            ->set('password', 'secret-password')
            ->set('password_confirmation', 'secret-password')
            ->call('register')
            ->assertHasNoErrors()
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated('web');
        $this->assertDatabaseHas('users', ['email' => 'jane@example.com', 'name' => 'Jane Student']);
    }

    public function test_registration_requires_valid_data(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        Livewire::test(Register::class)
            ->set('name', '')
            ->set('email', 'taken@example.com')
            ->set('password', 'short')
            ->set('password_confirmation', 'different')
            ->call('register')
            ->assertHasErrors(['name', 'email', 'password']);

        $this->assertGuest('web');
    }

    public function test_authenticated_students_are_redirected_away_from_registration(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('register'))
            ->assertRedirect(route('dashboard'));
    }
}
