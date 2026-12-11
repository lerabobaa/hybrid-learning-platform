<?php

namespace App\Livewire\Admin\MathAi;

use App\Enums\MathAi\TaskType;
use App\Models\MathAi\Task;
use App\Models\MathAi\Topic;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Create or edit an НМТ-format test task of a topic.
 */
#[Layout('layouts::admin')]
class TaskForm extends Component
{
    public Topic $topic;

    public ?Task $task = null;

    public string $type = 'single_choice';

    public string $subtopic_id = '';

    public string $prompt = '';

    /** @var array<int, string> Single choice: options А–Д */
    public array $options = ['', '', '', '', ''];

    public ?string $correct = null;

    /** @var array<int, string> Matching: rows 1–3 */
    public array $left = ['', '', ''];

    /** @var array<int, string> Matching: options А–Д */
    public array $right = ['', '', '', '', ''];

    /** @var array<int, ?string> Matching: chosen option for each row */
    public array $pairs = [null, null, null];

    public string $short_answer = '';

    public string $hint = '';

    public string $explanation = '';

    public int $position = 1;

    public function mount(Topic $topic, ?Task $task = null): void
    {
        $this->topic = $topic;

        if (! $task?->exists) {
            $this->position = (int) $topic->tasks()->max('position') + 1;

            return;
        }

        $this->task = $task;
        $this->type = $task->type->value;
        $this->subtopic_id = (string) $task->subtopic_id;
        $this->prompt = $task->prompt;
        $this->hint = (string) $task->hint;
        $this->explanation = (string) $task->explanation;
        $this->position = $task->position;

        match ($task->type) {
            TaskType::SingleChoice => [$this->options, $this->correct] = [array_values($task->options), (string) $task->answer],
            TaskType::Matching => [$this->left, $this->right, $this->pairs] = [
                array_values($task->options['left']), array_values($task->options['right']), array_map('strval', $task->answer),
            ],
            TaskType::ShortAnswer => $this->short_answer = str_replace('.', ',', (string) $task->answer),
        };
    }

    public function save()
    {
        $type = TaskType::from($this->validate(['type' => ['required', Rule::enum(TaskType::class)]])['type']);
        $letters = range(0, TaskType::OPTION_COUNT - 1);

        $rules = [
            'subtopic_id' => ['nullable', Rule::exists('mathai_subtopics', 'id')->where('topic_id', $this->topic->id)],
            'prompt' => ['required', 'string', 'max:5000'],
            'hint' => ['nullable', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'position' => ['required', 'integer', 'min:1', 'max:999'],
        ] + match ($type) {
            TaskType::SingleChoice => [
                'options' => ['required', 'array', 'size:'.TaskType::OPTION_COUNT],
                'options.*' => ['required', 'string', 'max:500'],
                'correct' => ['required', Rule::in($letters)],
            ],
            TaskType::Matching => [
                'left' => ['required', 'array', 'size:'.TaskType::MATCHING_ROWS],
                'left.*' => ['required', 'string', 'max:500'],
                'right' => ['required', 'array', 'size:'.TaskType::OPTION_COUNT],
                'right.*' => ['required', 'string', 'max:500'],
                'pairs' => ['required', 'array', 'size:'.TaskType::MATCHING_ROWS],
                'pairs.*' => ['required', Rule::in($letters)],
            ],
            TaskType::ShortAnswer => [
                'short_answer' => ['required', 'string', 'max:30', function ($attribute, $value, $fail) {
                    if (Task::parseNumber($value) === null) {
                        $fail('Відповідь має бути числом, наприклад 12 або 2,5.');
                    }
                }],
            ],
        };

        $validated = $this->validate($rules, [
            'options.*.required' => 'Заповніть варіант відповіді.',
            'left.*.required' => 'Заповніть рядок.',
            'right.*.required' => 'Заповніть варіант відповіді.',
            'correct.required' => 'Позначте правильну відповідь.',
            'pairs.*.required' => 'Оберіть відповідь для цього рядка.',
        ], [
            'subtopic_id' => 'підтема', 'prompt' => 'умова', 'hint' => 'підказка', 'explanation' => 'розв’язання',
            'position' => 'порядок', 'short_answer' => 'правильна відповідь',
        ]);

        [$options, $answer] = match ($type) {
            TaskType::SingleChoice => [array_values($validated['options']), (int) $validated['correct']],
            TaskType::Matching => [
                ['left' => array_values($validated['left']), 'right' => array_values($validated['right'])],
                array_map('intval', array_values($validated['pairs'])),
            ],
            TaskType::ShortAnswer => [null, $this->normalizedNumber($validated['short_answer'])],
        };

        $data = [
            'type' => $type,
            'subtopic_id' => $validated['subtopic_id'] ?: null,
            'prompt' => $validated['prompt'],
            'options' => $options,
            'answer' => $answer,
            'hint' => $validated['hint'] ?: null,
            'explanation' => $validated['explanation'] ?: null,
            'position' => $validated['position'],
        ];

        if ($this->task) {
            $this->task->update($data);
        } else {
            $this->task = $this->topic->tasks()->create($data);
        }

        session()->flash('status', 'Завдання збережено.');

        return $this->redirectRoute('admin.lessons.tasks.edit', [$this->topic, $this->task], navigate: true);
    }

    public function delete()
    {
        $this->task?->delete();

        session()->flash('status', 'Завдання видалено.');

        return $this->redirectRoute('admin.lessons.topic', $this->topic, navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.mathai.task-form', [
            'subtopics' => $this->topic->subtopics()->get(['id', 'title']),
            'taskType' => TaskType::tryFrom($this->type) ?? TaskType::SingleChoice,
        ])->title($this->task ? 'Завдання '.$this->task->position : 'Нове завдання');
    }

    /**
     * Store numbers with a dot so they parse the same everywhere ("2,5" → "2.5").
     */
    private function normalizedNumber(string $value): string
    {
        $number = Task::parseNumber($value);

        return rtrim(rtrim(number_format($number, 10, '.', ''), '0'), '.');
    }
}
