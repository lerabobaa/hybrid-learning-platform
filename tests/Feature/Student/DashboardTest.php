<?php

namespace Tests\Feature\Student;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_students_see_their_learning_space(): void
    {
        $this->actingAs(User::factory()->create(['name' => 'Jane Student']))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Hi, Jane Student')
            ->assertSee('No lessons yet');
    }
}
