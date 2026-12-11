<?php

namespace Tests\Unit\MathAi;

use App\Enums\MathAi\TaskType;
use App\Models\MathAi\Task;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class TaskGradingTest extends TestCase
{
    public function test_single_choice(): void
    {
        $task = new Task(['type' => TaskType::SingleChoice, 'options' => ['a', 'b', 'c', 'd', 'e'], 'answer' => 2]);

        $this->assertSame(['points' => 1, 'correct' => true], $task->grade(2));
        $this->assertSame(['points' => 1, 'correct' => true], $task->grade('2'));
        $this->assertSame(['points' => 0, 'correct' => false], $task->grade(1));
        $this->assertSame(['points' => 0, 'correct' => false], $task->grade(null));
        $this->assertSame('В', $task->correctAnswerText());
    }

    public function test_matching_gives_a_point_per_correct_row(): void
    {
        $task = new Task(['type' => TaskType::Matching, 'options' => ['left' => [1, 2, 3], 'right' => [1, 2, 3, 4, 5]], 'answer' => [1, 0, 2]]);

        $this->assertSame(['points' => 3, 'correct' => true], $task->grade([1, 0, 2]));
        $this->assertSame(['points' => 2, 'correct' => false], $task->grade([1, 1, 2]));
        $this->assertSame(['points' => 0, 'correct' => false], $task->grade([4, 4, 4]));
        $this->assertSame(['points' => 0, 'correct' => false], $task->grade('garbage'));
        $this->assertSame('1 — Б, 2 — А, 3 — В', $task->correctAnswerText());
    }

    #[DataProvider('shortAnswers')]
    public function test_short_answer(string $given, bool $correct): void
    {
        $task = new Task(['type' => TaskType::ShortAnswer, 'answer' => '1.5']);

        $this->assertSame(['points' => $correct ? 2 : 0, 'correct' => $correct], $task->grade($given));
    }

    public static function shortAnswers(): array
    {
        return [
            'dot' => ['1.5', true],
            'comma' => ['1,5', true],
            'spaces' => [' 1,50 ', true],
            'wrong' => ['2', false],
            'not a number' => ['півтора', false],
            'empty' => ['', false],
        ];
    }

    public function test_short_answer_with_negative_number(): void
    {
        $task = new Task(['type' => TaskType::ShortAnswer, 'answer' => '-4']);

        $this->assertTrue($task->grade('−4')['correct']);
        $this->assertSame('-4', $task->correctAnswerText());
    }

    public function test_max_points_follow_the_nmt_format(): void
    {
        $this->assertSame(1, TaskType::SingleChoice->maxPoints());
        $this->assertSame(3, TaskType::Matching->maxPoints());
        $this->assertSame(2, TaskType::ShortAnswer->maxPoints());
    }
}
