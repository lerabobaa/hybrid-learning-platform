<?php

namespace Tests\Feature\MathAi;

use App\Enums\MathAi\TaskType;
use App\Models\MathAi\Subtopic;
use App\Models\MathAi\Task;
use App\Models\MathAi\Topic;
use Database\Seeders\MathAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MathAiSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_loads_the_curriculum(): void
    {
        $this->seed(MathAiSeeder::class);

        $this->assertSame(['Функції', 'Тригонометрія', 'Стереометрія'], Topic::orderBy('position')->pluck('title')->all());
        $this->assertSame(14, Subtopic::count());
        $this->assertSame(27, Task::count());
        $this->assertSame(0, Subtopic::whereNull('cheat_sheet')->count());
        $this->assertSame(0, Task::whereNull('hint')->orWhereNull('subtopic_id')->count());

        foreach (Topic::with('tasks')->get() as $topic) {
            $types = $topic->tasks->map(fn (Task $task) => $task->type)->unique();

            $this->assertCount(3, $types, "{$topic->title}: every НМТ format is present");
            $this->assertSame(13, $topic->maxScore());
        }
    }

    public function test_every_seeded_answer_is_accepted_by_its_own_task(): void
    {
        $this->seed(MathAiSeeder::class);

        foreach (Task::all() as $task) {
            $this->assertTrue($task->grade($task->answer)['correct'], "Task {$task->key}");
        }

        $this->assertSame(['points' => 2, 'correct' => true], Task::where('key', 'f-exp-equation')->first()->grade('1,5'));
        $this->assertSame(TaskType::Matching, Task::where('key', 'f-properties')->first()->type);
    }

    public function test_running_it_again_adds_nothing_and_keeps_admin_edits(): void
    {
        $this->seed(MathAiSeeder::class);

        Topic::where('slug', 'funktsii')->update(['title' => 'Функції (оновлено)']);
        Subtopic::where('slug', 'pokhidna')->update(['cheat_sheet' => 'Новий текст']);
        Task::where('key', 'f-vertex')->update(['hint' => 'Нова підказка']);

        $this->seed(MathAiSeeder::class);

        $this->assertSame(3, Topic::count());
        $this->assertSame(14, Subtopic::count());
        $this->assertSame(27, Task::count());
        $this->assertSame('Функції (оновлено)', Topic::where('slug', 'funktsii')->value('title'));
        $this->assertSame('Новий текст', Subtopic::where('slug', 'pokhidna')->value('cheat_sheet'));
        $this->assertSame('Нова підказка', Task::where('key', 'f-vertex')->value('hint'));
    }

    public function test_it_is_called_from_the_database_seeder(): void
    {
        $this->seed();

        $this->assertSame(3, Topic::count());
    }
}
