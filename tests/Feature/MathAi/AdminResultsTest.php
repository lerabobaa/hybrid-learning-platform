<?php

namespace Tests\Feature\MathAi;

use App\Livewire\Admin\MathAi\Results;
use App\Models\Admin;
use App\Models\MathAi\Task;
use App\Models\MathAi\TestAttempt;
use App\Models\MathAi\Topic;
use App\Models\User;
use Database\Seeders\MathAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminResultsTest extends TestCase
{
    use RefreshDatabase;

    private User $tested;

    private User $untested;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MathAiSeeder::class);
        $this->tested = User::factory()->create(['name' => 'Олена Тестова', 'email' => 'olena@example.com']);
        $this->untested = User::factory()->create(['name' => 'Петро Новий', 'email' => 'petro@example.com']);

        $topic = Topic::where('slug', 'funktsii')->first();
        $task = Task::where('key', 'f-vertex')->first();

        foreach ([[5, now()->subDay()], [10, now()]] as [$score, $finishedAt]) {
            TestAttempt::create([
                'user_id' => $this->tested->id, 'topic_id' => $topic->id, 'task_ids' => $topic->tasks->pluck('id')->all(),
                'current_index' => 9, 'score' => $score, 'max_score' => 13, 'started_at' => $finishedAt->copy()->subMinutes(12),
                'finished_at' => $finishedAt,
            ])->answers()->create([
                'task_id' => $task->id, 'response' => 0, 'tries' => 2, 'is_correct' => false, 'correct_first_try' => false, 'points' => 0,
            ]);
        }

        $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_results_list_every_student_with_their_best_score(): void
    {
        $this->get(route('admin.results'))
            ->assertOk()
            ->assertSee('Результати тестів')
            ->assertSeeInOrder(['Функції', 'Тригонометрія', 'Стереометрія'])
            ->assertSee('Олена Тестова')
            ->assertSee('77%')
            ->assertSee('10/13 · 2 спроби')
            ->assertSee('Петро Новий');
    }

    public function test_results_can_be_filtered(): void
    {
        Livewire::test(Results::class)
            ->set('onlyTested', true)
            ->assertSee('Олена Тестова')
            ->assertDontSee('Петро Новий')
            ->set('onlyTested', false)
            ->set('search', 'petro')
            ->assertSee('Петро Новий')
            ->assertDontSee('Олена Тестова');
    }

    public function test_student_details_show_attempts_and_answers(): void
    {
        $this->get(route('admin.results.student', $this->tested))
            ->assertOk()
            ->assertSee('Олена Тестова')
            ->assertSee('olena@example.com')
            ->assertSee('Завершених спроб: 2')
            ->assertSee('10 з 13 балів')
            ->assertSee('12 хв')
            ->assertSee('Найкраще: 77%', false)
            ->assertSee('Тест ще не розпочато.');
    }

    public function test_student_without_results(): void
    {
        $this->get(route('admin.results.student', $this->untested))
            ->assertOk()
            ->assertSee('Завершених спроб: 0');
    }
}
