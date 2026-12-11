<?php

namespace App\Livewire\Student\MathAi;

use App\Enums\MathAi\TaskType;
use App\Models\MathAi\Task;
use App\Models\MathAi\TestAttempt;
use App\Models\MathAi\Topic;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * НМТ-format topic test.
 *
 * One task at a time. A wrong first answer reveals the hint and allows one more try; points are awarded for the
 * first try only (matching: one point per correct row). Answers are checked on the server, so correct answers are
 * never sent to the browser before the student has used their tries.
 */
#[Layout('layouts::app')]
class TopicTest extends Component
{
    public Topic $topic;

    #[Locked]
    public ?int $attemptId = null;

    public ?string $choice = null;

    /** @var array<int, ?string> */
    public array $matching = [null, null, null];

    public string $short = '';

    public function mount(Topic $topic): void
    {
        $this->topic = $topic;
        $this->attemptId = TestAttempt::where('user_id', Auth::id())
            ->where('topic_id', $topic->id)
            ->whereNull('finished_at')
            ->latest('id')
            ->value('id');

        $this->fillInputsFromAnswer();
    }

    public function start(): void
    {
        $tasks = $this->topic->tasks()->get();

        if ($tasks->isEmpty()) {
            return;
        }

        $attempt = DB::transaction(function () use ($tasks) {
            TestAttempt::where('user_id', Auth::id())->where('topic_id', $this->topic->id)
                ->whereNull('finished_at')->delete();

            return TestAttempt::create([
                'user_id' => Auth::id(),
                'topic_id' => $this->topic->id,
                'task_ids' => $tasks->pluck('id')->all(),
                'max_score' => $tasks->sum(fn (Task $task) => $task->maxPoints()),
                'started_at' => now(),
            ]);
        });

        $this->attemptId = $attempt->id;
        $this->resetInputs();
    }

    public function check(): void
    {
        $attempt = $this->activeAttempt();
        $task = $attempt ? $this->currentTask($attempt) : null;
        $answer = $task ? $attempt->answers()->where('task_id', $task->id)->first() : null;

        if (! $task || ($answer && ! $answer->canRetry())) {
            return;
        }

        $response = $this->validatedResponse($task);
        $this->resetValidation();
        $result = $task->grade($response);

        if ($answer) {
            $answer->update(['response' => $response, 'tries' => $answer->tries + 1, 'is_correct' => $result['correct']]);
        } else {
            $attempt->answers()->create([
                'task_id' => $task->id,
                'response' => $response,
                'tries' => 1,
                'is_correct' => $result['correct'],
                'correct_first_try' => $result['correct'],
                'points' => $result['points'],
            ]);
        }

        $attempt->update(['score' => $attempt->answers()->sum('points')]);
    }

    public function next(): void
    {
        $attempt = $this->activeAttempt();
        $task = $attempt ? $this->currentTask($attempt) : null;

        if (! $task || ! $attempt->answers()->where('task_id', $task->id)->exists()) {
            return;
        }

        $this->advance($attempt);
    }

    public function render()
    {
        $attempt = $this->attemptId ? TestAttempt::where('user_id', Auth::id())->find($this->attemptId) : null;
        $task = $attempt && ! $attempt->isFinished() ? $this->currentTask($attempt) : null;
        $attempt?->load('answers');
        $tasks = $attempt ? $this->attemptTasks($attempt) : collect();

        return view('livewire.student.mathai.test', [
            'attempt' => $attempt,
            'tasks' => $tasks,
            'task' => $task,
            'answer' => $task ? $attempt->answers->firstWhere('task_id', $task->id) : null,
            'answers' => $attempt?->answers->keyBy('task_id') ?? collect(),
            'topicTasks' => $attempt ? collect() : $this->topic->tasks()->get(['id', 'type']),
            'previous' => TestAttempt::where('user_id', Auth::id())->where('topic_id', $this->topic->id)
                ->whereNotNull('finished_at')->latest('finished_at')->latest('id')->get(),
        ])->title('Тест · '.$this->topic->title);
    }

    private function activeAttempt(): ?TestAttempt
    {
        return TestAttempt::where('id', $this->attemptId)
            ->where('user_id', Auth::id())
            ->whereNull('finished_at')
            ->first();
    }

    /**
     * Tasks of the attempt in order; tasks deleted by an admin after the attempt started are skipped.
     *
     * @return Collection<int, Task>
     */
    private function attemptTasks(TestAttempt $attempt): Collection
    {
        $tasks = Task::whereIn('id', $attempt->task_ids)->get()->keyBy('id');

        return collect($attempt->task_ids)->map(fn ($id) => $tasks->get($id))->filter()->values();
    }

    /**
     * The task to answer now, or null when the attempt has just been finished because no tasks are left.
     */
    private function currentTask(TestAttempt $attempt): ?Task
    {
        while ($attempt->current_index < count($attempt->task_ids)) {
            if ($task = Task::find($attempt->task_ids[$attempt->current_index])) {
                return $task;
            }

            $attempt->increment('current_index');
        }

        $this->finish($attempt);

        return null;
    }

    private function advance(TestAttempt $attempt): void
    {
        $attempt->increment('current_index');
        $this->resetInputs();

        if ($attempt->current_index >= count($attempt->task_ids)) {
            $this->finish($attempt);
        }
    }

    private function finish(TestAttempt $attempt): void
    {
        $attempt->update([
            'score' => $attempt->answers()->sum('points'),
            'max_score' => $this->attemptTasks($attempt)->sum(fn (Task $task) => $task->maxPoints()),
            'finished_at' => now(),
        ]);
    }

    private function validatedResponse(Task $task): mixed
    {
        return match ($task->type) {
            TaskType::SingleChoice => $this->choiceIndex($this->choice)
                ?? throw ValidationException::withMessages(['choice' => 'Оберіть один варіант відповіді.']),
            TaskType::Matching => $this->matchingResponse(),
            TaskType::ShortAnswer => Task::parseNumber($this->short) !== null
                ? $this->short
                : throw ValidationException::withMessages(['short' => 'Введіть число, наприклад 12 або 2,5.']),
        };
    }

    /**
     * @return array<int, int>
     */
    private function matchingResponse(): array
    {
        $response = [];

        foreach (range(0, TaskType::MATCHING_ROWS - 1) as $row) {
            $response[] = $this->choiceIndex($this->matching[$row] ?? null)
                ?? throw ValidationException::withMessages(['matching' => 'Оберіть відповідь для кожного рядка 1–3.']);
        }

        return $response;
    }

    private function choiceIndex(mixed $value): ?int
    {
        return is_numeric($value) && (int) $value >= 0 && (int) $value < TaskType::OPTION_COUNT ? (int) $value : null;
    }

    private function resetInputs(): void
    {
        $this->reset('choice', 'matching', 'short');
        $this->resetValidation();
    }

    /**
     * Restore the inputs of the current task when the student comes back to an unfinished attempt.
     */
    private function fillInputsFromAnswer(): void
    {
        if (! $this->attemptId) {
            return;
        }

        $attempt = TestAttempt::find($this->attemptId);
        $taskId = $attempt->task_ids[$attempt->current_index] ?? null;
        $answer = $taskId ? $attempt->answers()->where('task_id', $taskId)->first() : null;
        $task = $answer?->task;

        if (! $task) {
            return;
        }

        match ($task->type) {
            TaskType::SingleChoice => $this->choice = (string) $answer->response,
            TaskType::Matching => $this->matching = array_map('strval', $answer->response),
            TaskType::ShortAnswer => $this->short = (string) $answer->response,
        };
    }
}
