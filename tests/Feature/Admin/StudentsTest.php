<?php

namespace Tests\Feature\Admin;

use App\Livewire\Admin\Students;
use App\Models\Admin;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StudentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_dashboard_shows_student_stats(): void
    {
        User::factory()->create(['name' => 'Recent Student']);
        User::factory()->create(['created_at' => now()->subMonth()]);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Зареєстровані учні')
            ->assertSee('Recent Student');
    }

    public function test_students_are_listed(): void
    {
        $students = User::factory(3)->create();

        $this->get(route('admin.students'))
            ->assertOk()
            ->assertSeeLivewire(Students::class)
            ->assertSee($students->pluck('email')->all());
    }

    public function test_students_can_be_searched(): void
    {
        User::factory()->create(['name' => 'Alice Anders', 'email' => 'alice@example.com']);
        User::factory()->create(['name' => 'Bob Brown', 'email' => 'bob@example.com']);

        Livewire::test(Students::class)
            ->set('search', 'alice')
            ->assertSee('alice@example.com')
            ->assertDontSee('bob@example.com');
    }

    public function test_student_list_paginates_with_localized_controls(): void
    {
        $oldest = User::factory()->create(['created_at' => now()->subDay()]);
        User::factory(20)->create();

        Livewire::test(Students::class)
            ->assertSee('Наступна сторінка')
            ->assertDontSee($oldest->email)
            ->call('nextPage')
            ->assertSee('Записи 21–21 з 21')
            ->assertSee($oldest->email);
    }

    public function test_settings_page_is_displayed(): void
    {
        $this->get(route('admin.settings'))->assertOk()->assertSee('Налаштування');
    }
}
