<?php

namespace Tests\Feature\MathAi;

use App\Enums\MathAi\TaskType;
use App\Livewire\Admin\MathAi\SubtopicForm;
use App\Livewire\Admin\MathAi\TaskForm;
use App\Livewire\Admin\MathAi\TopicEdit;
use App\Models\Admin;
use App\Models\MathAi\Subtopic;
use App\Models\MathAi\Task;
use App\Models\MathAi\Topic;
use App\Models\User;
use Database\Seeders\MathAiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminLessonsTest extends TestCase
{
    use RefreshDatabase;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MathAiSeeder::class);
        $this->topic = Topic::where('slug', 'funktsii')->first();
    }

    private function asAdmin(): static
    {
        return $this->actingAs(Admin::factory()->create(), 'admin');
    }

    public function test_guests_and_students_cannot_open_the_admin_sections(): void
    {
        foreach ([route('admin.lessons'), route('admin.lessons.topic', $this->topic), route('admin.results')] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        $this->actingAs(User::factory()->create())->get(route('admin.lessons'))->assertRedirect(route('admin.login'));
    }

    public function test_topics_are_listed_with_counts(): void
    {
        $this->asAdmin()->get(route('admin.lessons'))
            ->assertOk()
            ->assertSeeInOrder(['Функції', '5', '9', 'Тригонометрія', '5', '9', 'Стереометрія', '4', '9']);
    }

    public function test_topic_page_lists_subtopics_and_tasks(): void
    {
        $this->asAdmin()->get(route('admin.lessons.topic', $this->topic))
            ->assertOk()
            ->assertSee('Похідна та її застосування')
            ->assertSee('Тест за темою · 9 завдань')
            ->assertSee('Максимум — 13 балів')
            ->assertSee('Відповідь: Б');
    }

    public function test_topic_can_be_edited(): void
    {
        $this->asAdmin();

        Livewire::test(TopicEdit::class, ['topic' => $this->topic])
            ->set('title', 'Функції та графіки')
            ->set('description', 'Новий опис')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('admin.lessons.topic', 'funktsii'));

        $this->assertSame('Функції та графіки', $this->topic->fresh()->title);
        $this->assertSame('Новий опис', $this->topic->fresh()->description);

        Livewire::test(TopicEdit::class, ['topic' => $this->topic->fresh()])
            ->set('slug', 'tryhonometriia')
            ->set('title', '')
            ->call('save')
            ->assertHasErrors(['slug', 'title']);
    }

    public function test_subtopic_can_be_created_edited_and_deleted(): void
    {
        $this->asAdmin();

        Livewire::test(SubtopicForm::class, ['topic' => $this->topic])
            ->assertSet('position', 6)
            ->set('title', 'Первісна та інтеграл')
            ->set('cheat_sheet', "## Таблиця первісних\n\$\\int x^n\\,dx = \\dfrac{x^{n+1}}{n+1} + C\$")
            ->set('lesson_url', 'https://example.com/integral')
            ->set('interactive_type', 'graph')
            ->call('save')
            ->assertHasNoErrors();

        $subtopic = Subtopic::where('title', 'Первісна та інтеграл')->firstOrFail();
        $this->assertSame('pervisna-ta-integral', $subtopic->slug);
        $this->assertSame('https://example.com/integral', $subtopic->lesson_url);

        $this->get(route('admin.lessons.subtopics.edit', [$this->topic, $subtopic]))
            ->assertOk()
            ->assertSee('Як побачить учень')
            ->assertSee('Таблиця первісних');

        Livewire::test(SubtopicForm::class, ['topic' => $this->topic, 'subtopic' => $subtopic])
            ->set('lesson_url', '')
            ->set('summary', 'Короткий опис')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNull($subtopic->fresh()->lesson_url);
        $this->assertSame('Короткий опис', $subtopic->fresh()->summary);

        Livewire::test(SubtopicForm::class, ['topic' => $this->topic, 'subtopic' => $subtopic])
            ->call('delete')
            ->assertRedirect(route('admin.lessons.topic', $this->topic));

        $this->assertModelMissing($subtopic);
    }

    public function test_subtopic_validation(): void
    {
        $this->asAdmin();

        Livewire::test(SubtopicForm::class, ['topic' => $this->topic])
            ->set('title', 'Дубль')
            ->set('slug', 'pokhidna')
            ->set('lesson_url', 'javascript:alert(1)')
            ->set('interactive_type', 'unknown')
            ->call('save')
            ->assertHasErrors(['slug', 'lesson_url', 'interactive_type']);

        Livewire::test(SubtopicForm::class, ['topic' => $this->topic])
            ->set('title', 'Тест')
            ->set('slug', 'test')
            ->call('save')
            ->assertHasErrors('slug');
    }

    public function test_single_choice_task_can_be_created(): void
    {
        $this->asAdmin();

        Livewire::test(TaskForm::class, ['topic' => $this->topic])
            ->set('prompt', 'Обчисліть $3^2$.')
            ->set('options', ['3', '6', '9', '12', '27'])
            ->set('correct', '2')
            ->set('hint', 'Помножте 3 на 3.')
            ->set('subtopic_id', (string) $this->topic->subtopics->first()->id)
            ->call('save')
            ->assertHasNoErrors();

        $task = Task::where('prompt', 'Обчисліть $3^2$.')->firstOrFail();
        $this->assertSame(TaskType::SingleChoice, $task->type);
        $this->assertSame(2, $task->answer);
        $this->assertSame(10, $task->position);
        $this->assertTrue($task->grade(2)['correct']);
    }

    public function test_matching_and_short_answer_tasks_can_be_created(): void
    {
        $this->asAdmin();

        Livewire::test(TaskForm::class, ['topic' => $this->topic])
            ->set('type', 'matching')
            ->set('prompt', 'Відповідність')
            ->set('left', ['1', '2', '3'])
            ->set('right', ['а', 'б', 'в', 'г', 'д'])
            ->set('pairs', ['4', '0', '2'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([4, 0, 2], Task::where('prompt', 'Відповідність')->first()->answer);

        Livewire::test(TaskForm::class, ['topic' => $this->topic])
            ->set('type', 'short_answer')
            ->set('prompt', 'Число')
            ->set('short_answer', '2,50')
            ->call('save')
            ->assertHasNoErrors();

        $task = Task::where('prompt', 'Число')->first();
        $this->assertSame('2.5', $task->answer);
        $this->assertTrue($task->grade('2,5')['correct']);
    }

    public function test_task_validation(): void
    {
        $this->asAdmin();

        Livewire::test(TaskForm::class, ['topic' => $this->topic])
            ->set('options', ['1', '', '3', '4', '5'])
            ->call('save')
            ->assertHasErrors(['prompt', 'options.1', 'correct']);

        Livewire::test(TaskForm::class, ['topic' => $this->topic])
            ->set('type', 'short_answer')
            ->set('prompt', 'Число')
            ->set('short_answer', 'два')
            ->call('save')
            ->assertHasErrors('short_answer');

        $otherTopicSubtopic = Topic::where('slug', 'stereometriia')->first()->subtopics->first();

        Livewire::test(TaskForm::class, ['topic' => $this->topic])
            ->set('type', 'matching')
            ->set('prompt', 'Відповідність')
            ->set('left', ['1', '2', '3'])
            ->set('right', ['а', 'б', 'в', 'г', 'д'])
            ->set('pairs', ['4', null, '2'])
            ->set('subtopic_id', (string) $otherTopicSubtopic->id)
            ->call('save')
            ->assertHasErrors(['pairs.1', 'subtopic_id']);

        $this->assertSame(27, Task::count());
    }

    public function test_existing_task_can_be_edited_and_deleted(): void
    {
        $this->asAdmin();
        $task = Task::where('key', 'f-properties')->first();

        $this->get(route('admin.lessons.tasks.edit', [$this->topic, $task]))->assertOk()->assertSee('Як побачить учень');

        Livewire::test(TaskForm::class, ['topic' => $this->topic, 'task' => $task])
            ->assertSet('type', 'matching')
            ->assertSet('pairs', ['1', '0', '2'])
            ->set('pairs', ['1', '0', '3'])
            ->set('hint', 'Оновлена підказка')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([1, 0, 3], $task->fresh()->answer);
        $this->assertSame('Оновлена підказка', $task->fresh()->hint);

        Livewire::test(TaskForm::class, ['topic' => $this->topic, 'task' => $task])->call('delete');
        $this->assertModelMissing($task);
    }

    public function test_task_of_another_topic_is_not_found(): void
    {
        $task = Task::where('key', 's-cone-height')->first();

        $this->asAdmin()->get(route('admin.lessons.tasks.edit', [$this->topic, $task]))->assertNotFound();
    }
}
