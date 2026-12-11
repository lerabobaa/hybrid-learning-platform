<?php

namespace Tests\Feature\MathAi;

use App\Enums\MathAi\TaskType;
use App\Livewire\Student\Account;
use App\Livewire\Student\MathAi\TopicTest;
use App\Models\MathAi\Task;
use App\Models\MathAi\TestAnswer;
use App\Models\MathAi\TestAttempt;
use App\Models\MathAi\Topic;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class TopicTestTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->topic = Topic::create(['slug' => 'demo', 'title' => 'Демо', 'position' => 1]);

        $this->topic->tasks()->createMany([
            ['type' => TaskType::SingleChoice, 'prompt' => 'Скільки буде $2 + 2$?', 'options' => ['1', '2', '3', '4', '5'], 'answer' => 3,
                'hint' => 'Порахуй на пальцях.', 'explanation' => 'Два і два — чотири.', 'position' => 1],
            ['type' => TaskType::Matching, 'prompt' => 'Відповідність', 'options' => ['left' => ['a', 'b', 'c'], 'right' => ['A', 'B', 'C', 'D', 'E']],
                'answer' => [1, 0, 2], 'hint' => 'Подумай ще.', 'position' => 2],
            ['type' => TaskType::ShortAnswer, 'prompt' => 'Половина від трьох', 'answer' => '1.5', 'hint' => 'Поділи на 2.', 'position' => 3],
        ]);

        $this->actingAs($this->user);
    }

    private function startedTest(): Testable
    {
        return Livewire::test(TopicTest::class, ['topic' => $this->topic])->call('start');
    }

    private function attempt(): TestAttempt
    {
        return TestAttempt::where('user_id', $this->user->id)->latest('id')->firstOrFail();
    }

    public function test_page_shows_the_intro_with_formats(): void
    {
        $this->get(route('lessons.test', $this->topic))
            ->assertOk()
            ->assertSee('Тест у форматі НМТ')
            ->assertSee('Вибір однієї відповіді')
            ->assertSee('Відповідність')
            ->assertSee('Коротка відповідь')
            ->assertSee('Почати тест');
    }

    public function test_correct_answers_score_full_points(): void
    {
        $this->startedTest()
            ->assertSee('Завдання 1 з 3')
            ->set('choice', '3')->call('check')
            ->assertSee('Правильно!')
            ->assertSee('Два і два — чотири.')
            ->call('next')
            ->set('matching', ['1', '0', '2'])->call('check')
            ->assertSee('Правильно!')
            ->call('next')
            ->set('short', '1,5')->call('check')
            ->assertSee('Правильно!')
            ->call('next')
            ->assertSee('Розбір відповідей')
            ->assertSee('6 з 6 балів');

        $attempt = $this->attempt();
        $this->assertNotNull($attempt->finished_at);
        $this->assertSame(6, $attempt->score);
        $this->assertSame(6, $attempt->max_score);
        $this->assertSame(100, $attempt->percentage());
    }

    public function test_wrong_answer_shows_hint_and_allows_one_retry_without_points(): void
    {
        $test = $this->startedTest()
            ->set('choice', '0')->call('check')
            ->assertSee('Поки що неправильно')
            ->assertSee('Порахуй на пальцях.')
            ->assertDontSee('Два і два — чотири.')
            ->assertDontSee('Правильна відповідь');

        $test->set('choice', '3')->call('check')
            ->assertSee('Правильно з другої спроби')
            ->assertSee('Два і два — чотири.');

        $answer = TestAnswer::firstOrFail();
        $this->assertSame(2, $answer->tries);
        $this->assertTrue($answer->is_correct);
        $this->assertFalse($answer->correct_first_try);
        $this->assertSame(0, $answer->points);

        // A third try is ignored.
        $test->set('choice', '1')->call('check');
        $this->assertSame(2, $answer->fresh()->tries);
        $this->assertTrue($answer->fresh()->is_correct);
    }

    public function test_two_wrong_answers_reveal_the_correct_answer(): void
    {
        $this->startedTest()
            ->set('choice', '0')->call('check')
            ->set('choice', '1')->call('check')
            ->assertSee('Неправильно. Правильна відповідь: Г.')
            ->assertSee('Наступне завдання');
    }

    public function test_matching_gives_partial_points_for_the_first_try(): void
    {
        $test = $this->startedTest()->set('choice', '3')->call('check')->call('next')
            ->set('matching', ['1', '1', '2'])->call('check')
            ->assertSee('Правильно 2 з 3 відповідностей')
            ->assertSee('Подумай ще.');

        $test->set('matching', ['1', '0', '2'])->call('check')->assertSee('Правильно з другої спроби');

        $this->assertSame(2, TestAnswer::where('task_id', Task::where('type', 'matching')->value('id'))->value('points'));
        $this->assertSame(3, $this->attempt()->score);
    }

    public function test_inputs_are_validated(): void
    {
        $this->startedTest()
            ->call('check')->assertHasErrors('choice')
            ->set('choice', '3')->call('check')->assertHasNoErrors()->call('next')
            ->set('matching', ['1', null, '2'])->call('check')->assertHasErrors('matching')
            ->set('matching', ['1', '0', '2'])->call('check')->call('next')
            ->set('short', 'півтора')->call('check')->assertHasErrors('short');

        $this->assertSame(2, TestAnswer::count());
    }

    public function test_next_requires_an_answer_and_skipping_after_hint_keeps_zero(): void
    {
        $this->startedTest()
            ->call('next')
            ->assertSee('Завдання 1 з 3')
            ->set('choice', '0')->call('check')
            ->call('next')
            ->assertSee('Завдання 2 з 3');

        $this->assertSame(1, $this->attempt()->current_index);
    }

    public function test_an_unfinished_attempt_is_resumed(): void
    {
        $this->startedTest()->set('choice', '3')->call('check')->call('next');

        Livewire::test(TopicTest::class, ['topic' => $this->topic])
            ->assertSee('Завдання 2 з 3')
            ->assertSee('Відповідність');

        $this->assertSame(1, TestAttempt::count());
    }

    public function test_starting_again_creates_a_new_attempt_and_keeps_results(): void
    {
        $test = $this->startedTest();
        foreach ([['choice', '3'], ['matching', ['1', '0', '2']], ['short', '1.5']] as [$field, $value]) {
            $test->set($field, $value)->call('check')->call('next');
        }

        $test->call('start')->assertSee('Завдання 1 з 3');

        $this->assertSame(2, TestAttempt::count());
        $this->assertSame(1, TestAttempt::whereNotNull('finished_at')->count());
    }

    public function test_tasks_deleted_during_an_attempt_are_skipped(): void
    {
        $test = $this->startedTest()->set('choice', '3')->call('check');
        Task::where('position', 2)->delete();

        $test->call('next')->assertSee('Половина від трьох')
            ->set('short', '1,5')->call('check')->call('next')
            ->assertSee('3 з 3 балів');
    }

    public function test_results_are_shown_on_the_account_page(): void
    {
        $test = $this->startedTest();
        foreach ([['choice', '3'], ['matching', ['1', '1', '2']], ['short', '7']] as [$field, $value]) {
            $test->set($field, $value)->call('check')->call('next');
        }

        Livewire::test(Account::class)
            ->assertSee('Прогрес з математики')
            ->assertSee('Демо')
            ->assertSee('Найкраще: 50% · 3 з 6 б.')
            ->assertSee('1 спроба');
    }

    public function test_attempts_of_other_students_are_not_shown(): void
    {
        $other = User::factory()->create();
        TestAttempt::create([
            'user_id' => $other->id, 'topic_id' => $this->topic->id, 'task_ids' => $this->topic->tasks->pluck('id')->all(),
            'max_score' => 6, 'started_at' => now(),
        ]);

        Livewire::test(TopicTest::class, ['topic' => $this->topic])
            ->assertSet('attemptId', null)
            ->assertSee('Почати тест');
    }
}
