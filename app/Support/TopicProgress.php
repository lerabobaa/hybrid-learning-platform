<?php

namespace App\Support;

use App\Enums\PlanItemType;
use App\Models\EnrollmentPlanItem;
use App\Models\EnrollmentPlanTopic;
use App\Models\PracticeAttempt;
use App\Models\Skill;
use App\Models\SubjectPlanItem;
use App\Models\TestAttempt;
use App\Models\TheoryStep;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Completion, skill progress and learning habits for one topic of a student's plan.
 */
class TopicProgress
{
    /** Share of a skill's progress that each kind of material gives. */
    public const SKILL_WEIGHTS = ['theory' => 25, 'practice' => 40, 'test' => 35];

    /** A lesson finished in less than this share of its expected time counts as rushed. */
    public const RUSHED_SHARE = 0.5;

    public readonly int $passed;

    public readonly int $total;

    public readonly int $percent;

    /** @var Collection<int, array{name: string, percent: int, level: string, note: string}> */
    public readonly Collection $skills;

    public readonly array $accuracy;

    public readonly array $pace;

    public readonly array $hints;

    public readonly array $repeatedErrors;

    /** @var array<int, Collection<int, PracticeAttempt>> */
    private array $practiceAttempts = [];

    /** @var array<int, Collection<int, TestAttempt>> */
    private array $testAttempts = [];

    /** @var array<int, int> */
    private array $theorySteps = [];

    /** @var array<int, int> */
    private array $practiceSteps = [];

    public function __construct(EnrollmentPlanTopic $topic)
    {
        $items = $topic->items;
        $this->load($items);

        $required = $topic->requiredItems();
        $this->total = $required->count();
        $this->passed = $required->filter->hasCompletedOnce()->count();
        $this->percent = $this->total > 0
            ? self::floorPercent($required->sum(fn (EnrollmentPlanItem $entry) => $this->completion($entry)) / $this->total)
            : 0;

        $this->skills = $this->skillProgress($items);
        $this->summarizeLearning($items);
    }

    public static function level(int $percent): string
    {
        return match (true) {
            $percent >= 90 => 'excellent',
            $percent >= 75 => 'good',
            $percent >= 60 => 'fair',
            $percent > 0 => 'low',
            default => 'none',
        };
    }

    private function load(Collection $items): void
    {
        $ids = fn (PlanItemType $type) => $items->filter(fn (EnrollmentPlanItem $entry) => $entry->item->type === $type);

        $practices = $ids(PlanItemType::Practice);
        if ($practices->isNotEmpty()) {
            $this->practiceAttempts = PracticeAttempt::query()
                ->whereIn('enrollment_plan_item_id', $practices->pluck('id'))
                ->orderBy('number')
                ->get(['id', 'enrollment_plan_item_id', 'number', 'step_progress', 'score', 'max_score', 'total_viewed_ms', 'completed_at'])
                ->groupBy('enrollment_plan_item_id')->all();
            $this->practiceSteps = SubjectPlanItem::query()->whereKey($practices->pluck('subject_plan_item_id'))
                ->get(['id', 'type', 'content'])
                ->mapWithKeys(fn (SubjectPlanItem $item) => [$item->id => count($item->practiceSteps())])->all();
        }

        $tests = $ids(PlanItemType::Test);
        if ($tests->isNotEmpty() && StudentTests::storageAvailable()) {
            $this->testAttempts = TestAttempt::query()
                ->whereIn('enrollment_plan_item_id', $tests->pluck('id'))
                ->whereNotNull('finished_at')
                ->orderBy('number')
                ->get(['id', 'enrollment_plan_item_id', 'number', 'questions', 'answers', 'score', 'max_score', 'passed', 'started_at', 'finished_at'])
                ->groupBy('enrollment_plan_item_id')->all();
        }

        $theories = $ids(PlanItemType::Theory);
        if ($theories->isNotEmpty() && TheoryStep::storageAvailable()) {
            $this->theorySteps = DB::table('theory_steps')
                ->whereIn('subject_plan_item_id', $theories->pluck('subject_plan_item_id'))
                ->groupBy('subject_plan_item_id')
                ->selectRaw('subject_plan_item_id, count(*) as steps')
                ->get()
                ->mapWithKeys(fn (object $row) => [(int) $row->subject_plan_item_id => (int) $row->steps])->all();
        }
    }

    /** Share of one material that is done, from 0 to 1. Results don't matter here, only completion. */
    private function completion(EnrollmentPlanItem $entry): float
    {
        if ($entry->hasCompletedOnce()) {
            return 1.0;
        }

        return match ($entry->item->type) {
            PlanItemType::Theory => $this->partial(
                count(array_filter($entry->theory_step_progress ?? [], fn ($step) => isset($step['completed_at']))),
                $this->theorySteps[$entry->subject_plan_item_id] ?? 0,
            ),
            PlanItemType::Practice => $this->partial(
                count(array_filter($entry->practice_step_progress ?? [], fn ($step) => isset($step['correct']))),
                $this->practiceSteps[$entry->subject_plan_item_id] ?? 0,
            ),
            default => 0.0,
        };
    }

    private function partial(int $done, int $total): float
    {
        return $total > 0 ? min(1, $done / $total) : 0.0;
    }

    /** Best completed practice result, from 0 to 1. */
    private function practiceResult(EnrollmentPlanItem $entry): ?float
    {
        $results = ($this->practiceAttempts[$entry->id] ?? collect())
            ->filter(fn (PracticeAttempt $attempt) => $attempt->completed_at && $attempt->max_score > 0)
            ->map(fn (PracticeAttempt $attempt) => $attempt->score / $attempt->max_score);

        if ($entry->completed_at && $entry->practice_max_score > 0) {
            $results->push($entry->practice_score / $entry->practice_max_score);
        }

        return $results->isEmpty() ? null : min(1, (float) $results->max());
    }

    /** Best finished test result, from 0 to 1. */
    private function testResult(EnrollmentPlanItem $entry): ?float
    {
        $results = ($this->testAttempts[$entry->id] ?? collect())
            ->filter(fn (TestAttempt $attempt) => $attempt->max_score > 0)
            ->map(fn (TestAttempt $attempt) => $attempt->score / $attempt->max_score);

        return $results->isEmpty() ? null : min(1, (float) $results->max());
    }

    private function skillProgress(Collection $items): Collection
    {
        if (! Skill::storageAvailable() || $items->isEmpty()) {
            return collect();
        }

        $skills = SubjectPlanItem::query()->whereKey($items->pluck('subject_plan_item_id'))
            ->with('skills:id,name')->get(['id'])
            ->mapWithKeys(fn (SubjectPlanItem $item) => [$item->id => $item->skills]);

        $groups = [];
        foreach ($items as $entry) {
            foreach ($skills[$entry->subject_plan_item_id] ?? [] as $skill) {
                $groups[$skill->id]['name'] = $skill->name;
                $groups[$skill->id]['items'][] = $entry;
            }
        }

        return collect($groups)
            ->map(fn (array $group) => $this->skill($group['name'], collect($group['items'])))
            ->sort(fn (array $a, array $b) => [$b['percent'], mb_strtolower($a['name'])] <=> [$a['percent'], mb_strtolower($b['name'])])
            ->values();
    }

    private function skill(string $name, Collection $items): array
    {
        $kinds = [];
        foreach ($items as $entry) {
            $kind = $entry->item->type->value;
            if (! isset(self::SKILL_WEIGHTS[$kind])) {
                continue;
            }

            [$score, $done] = match ($entry->item->type) {
                PlanItemType::Theory => [(float) ($entry->completed_at !== null), $entry->completed_at !== null],
                PlanItemType::Practice => [$this->practiceResult($entry) ?? 0.0, $entry->hasCompletedOnce()],
                default => [$this->testResult($entry) ?? 0.0, $entry->completed_at !== null],
            };

            $kinds[$kind]['scores'][] = $score;
            $kinds[$kind]['missing'] = ($kinds[$kind]['missing'] ?? 0) + (int) ! $done;
        }

        // A skill without theory, practice or tests spreads that share over the kinds it has.
        $weights = array_intersect_key(self::SKILL_WEIGHTS, $kinds);
        $weightTotal = array_sum($weights);
        $progress = 0.0;
        foreach ($kinds as $kind => $data) {
            $progress += $weights[$kind] / $weightTotal * array_sum($data['scores']) / count($data['scores']);
        }

        $percent = $weightTotal > 0 ? self::floorPercent($progress) : 0;
        $missing = array_keys(array_filter($kinds, fn (array $data) => $data['missing'] > 0));
        $started = $items->contains(fn (EnrollmentPlanItem $entry) => $entry->hasStarted());

        return [
            'name' => $name,
            'percent' => $percent,
            'level' => self::level($percent),
            'note' => $this->skillNote($missing, $kinds, $percent, $started),
        ];
    }

    private function skillNote(array $missing, array $kinds, int $percent, bool $started): string
    {
        if ($missing === []) {
            return $percent >= 100 ? 'Опрацьовано повністю' : 'Усе пройдено, результат можна покращити';
        }

        if (! $started && count($missing) === count($kinds)) {
            return 'Ще не розпочато';
        }

        $order = array_values(array_intersect(['theory', 'practice', 'test'], $missing));
        if (count($order) === 1) {
            return match ($order[0]) {
                'theory' => 'Залишилася лише теорія',
                'practice' => 'Залишилася лише практика',
                default => $kinds['test']['missing'] > 1 ? 'Залишилися лише тести' : 'Залишився лише тест',
            };
        }

        $names = array_map(fn (string $kind) => ['theory' => 'теорії', 'practice' => 'практики', 'test' => 'тестів'][$kind], $order);
        $last = array_pop($names);

        return 'Бракує '.($names ? implode(', ', $names).' й ' : '').$last;
    }

    private function summarizeLearning(Collection $items): void
    {
        $answers = ['correct' => 0, 'total' => 0];
        $hints = ['steps' => 0, 'withHints' => 0, 'used' => 0];
        $pace = ['total' => 0, 'rushed' => 0];
        $repeats = [];

        foreach ($items as $entry) {
            $material = $entry->item;
            $expectedMs = $material->expected_minutes * 60_000;

            if ($material->type === PlanItemType::Theory && $entry->completed_at) {
                $pace['total']++;
                $pace['rushed'] += (int) ($entry->viewed_ms < $expectedMs * self::RUSHED_SHARE);
            }

            if ($material->type === PlanItemType::Practice) {
                $attempts = ($this->practiceAttempts[$entry->id] ?? collect())
                    ->map(fn (PracticeAttempt $attempt) => [$attempt->step_progress ?? [], $attempt->total_viewed_ms, $attempt->completed_at !== null])
                    ->push([$entry->practice_step_progress ?? [], (int) $entry->viewed_ms, $entry->completed_at !== null]);

                $previousTotal = 0;
                $wrongBefore = [];
                foreach ($attempts as [$steps, $viewedMs, $completed]) {
                    if ($completed) {
                        $pace['total']++;
                        $pace['rushed'] += (int) ($viewedMs - $previousTotal < $expectedMs * self::RUSHED_SHARE);
                    }
                    $previousTotal = $viewedMs;

                    foreach ($steps as $id => $step) {
                        if (! isset($step['correct'])) {
                            continue;
                        }

                        $answers['total']++;
                        $answers['correct'] += (int) $step['correct'];
                        $hints['steps']++;
                        $hints['withHints'] += (int) (($step['hints'] ?? 0) > 0);
                        $hints['used'] += (int) ($step['hints'] ?? 0);

                        if (! $step['correct']) {
                            if (isset($wrongBefore[$id])) {
                                $repeats[$material->title] = ($repeats[$material->title] ?? 0) + 1;
                            }
                            $wrongBefore[$id] = true;
                        }
                    }
                }
            }

            if ($material->type === PlanItemType::Test) {
                $wrongBefore = [];
                foreach ($this->testAttempts[$entry->id] ?? [] as $attempt) {
                    $pace['total']++;
                    $durationMs = $attempt->finished_at->getTimestampMs() - $attempt->started_at->getTimestampMs();
                    $pace['rushed'] += (int) (! $attempt->passed && $durationMs < $expectedMs * self::RUSHED_SHARE);

                    foreach ($attempt->questions as $index => $question) {
                        $correct = ($attempt->answers[$index] ?? null) === $question['correct_option'];
                        $answers['total']++;
                        $answers['correct'] += (int) $correct;

                        if (! $correct) {
                            $id = $question['id'] ?? $index;
                            if (isset($wrongBefore[$id])) {
                                $repeats[$material->title] = ($repeats[$material->title] ?? 0) + 1;
                            }
                            $wrongBefore[$id] = true;
                        }
                    }
                }
            }
        }

        $this->accuracy = $answers + ['percent' => $answers['total'] > 0 ? self::floorPercent($answers['correct'] / $answers['total']) : null];
        $this->pace = $pace + ['percent' => $pace['total'] > 0 ? (int) round($pace['rushed'] * 100 / $pace['total']) : null];
        $this->hints = $hints;
        arsort($repeats);
        $this->repeatedErrors = ['count' => array_sum($repeats), 'top' => array_key_first($repeats)];
    }

    private static function floorPercent(float $share): int
    {
        // Keeps 99.99…% below 100 while absorbing float noise such as 0.35 * 100.
        return (int) floor(round($share * 100, 6));
    }
}
