<?php

namespace Database\Seeders;

use App\Enums\MathAi\TaskType;
use App\Models\MathAi\Subtopic;
use App\Models\MathAi\Task;
use App\Models\MathAi\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Loads the MATH AI curriculum (topics, subtopics with cheat sheets, НМТ test tasks) from
 * database/seeders/data/mathai/curriculum.json.
 *
 * Only missing records are created (matched by topic slug, subtopic slug and task key), so the seeder is safe to
 * run again on a live database: content edited in the admin panel is never overwritten.
 *
 *     php artisan db:seed --class=MathAiSeeder --force
 */
class MathAiSeeder extends Seeder
{
    public const DATA_FILE = __DIR__.'/data/mathai/curriculum.json';

    public function run(): void
    {
        $data = json_decode(file_get_contents(self::DATA_FILE), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($data) {
            foreach ($data['topics'] as $topicPosition => $topicData) {
                $topic = Topic::firstOrCreate(['slug' => $topicData['slug']], [
                    'title' => $topicData['title'],
                    'description' => $topicData['description'] ?? null,
                    'position' => $topicPosition + 1,
                ]);

                $subtopics = [];

                foreach ($topicData['subtopics'] as $position => $subtopicData) {
                    $subtopics[$subtopicData['slug']] = Subtopic::firstOrCreate(
                        ['topic_id' => $topic->id, 'slug' => $subtopicData['slug']],
                        [
                            'title' => $subtopicData['title'],
                            'summary' => $subtopicData['summary'] ?? null,
                            'cheat_sheet' => $subtopicData['cheat_sheet'] ?? null,
                            'lesson_url' => $subtopicData['lesson_url'] ?? null,
                            'interactive_type' => $subtopicData['interactive_type'] ?? null,
                            'position' => $position + 1,
                        ],
                    );
                }

                foreach ($topicData['tasks'] as $position => $taskData) {
                    $this->validateTask($topicData['slug'], $taskData);

                    Task::firstOrCreate(['topic_id' => $topic->id, 'key' => $taskData['key']], [
                        'subtopic_id' => isset($taskData['subtopic'])
                            ? ($subtopics[$taskData['subtopic']] ?? Subtopic::where('topic_id', $topic->id)->where('slug', $taskData['subtopic'])->first())?->id
                            : null,
                        'type' => $taskData['type'],
                        'prompt' => $taskData['prompt'],
                        'options' => $taskData['options'] ?? null,
                        'answer' => $taskData['answer'],
                        'hint' => $taskData['hint'] ?? null,
                        'explanation' => $taskData['explanation'] ?? null,
                        'position' => $position + 1,
                    ]);
                }
            }
        });
    }

    /**
     * Fail loudly on malformed task data instead of seeding a task that can't be answered.
     */
    private function validateTask(string $topic, array $task): void
    {
        $type = TaskType::tryFrom($task['type'] ?? '');
        $valid = match ($type) {
            TaskType::SingleChoice => count($task['options'] ?? []) === TaskType::OPTION_COUNT
                && is_int($task['answer']) && $task['answer'] >= 0 && $task['answer'] < TaskType::OPTION_COUNT,
            TaskType::Matching => count($task['options']['left'] ?? []) === TaskType::MATCHING_ROWS
                && count($task['options']['right'] ?? []) === TaskType::OPTION_COUNT
                && is_array($task['answer']) && count($task['answer']) === TaskType::MATCHING_ROWS,
            TaskType::ShortAnswer => Task::parseNumber($task['answer'] ?? null) !== null,
            null => false,
        };

        if (! $valid) {
            throw new RuntimeException("Invalid MATH AI task [{$topic}/".($task['key'] ?? '?').'] in '.self::DATA_FILE);
        }
    }
}
