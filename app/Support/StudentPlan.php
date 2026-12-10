<?php

namespace App\Support;

use App\Enums\PlanItemType;
use App\Models\EnrollmentPlanItem;
use App\Models\EnrollmentPlanTopic;
use App\Models\SubjectEnrollment;
use App\Models\TheoryStep;
use Illuminate\Support\Collection;

class StudentPlan
{
    public readonly Collection $topics;

    public readonly Collection $items;

    public readonly Collection $topicNumbers;

    public readonly ?EnrollmentPlanItem $current;

    private readonly ?int $finalTestTopic;

    public function __construct(SubjectEnrollment $enrollment)
    {
        $testsAvailable = StudentTests::storageAvailable();
        $theoryStepsAvailable = TheoryStep::storageAvailable();
        $visible = fn ($query) => $query->where('is_visible', true)
            ->when(! $testsAvailable, fn ($query) => $query->where('type', '!=', PlanItemType::Test->value));
        $materialColumns = 'item:id,type,title,expected_minutes,is_pc_only'.($testsAvailable ? ',is_final_test,test_question_count' : '');

        $this->topics = $enrollment->planTopics()
            ->whereHas('items.item', $visible)
            ->with([
                'topic',
                'items' => fn ($query) => $query
                    ->select('id', 'enrollment_plan_topic_id', 'subject_plan_item_id', 'position', 'completed_at',
                        'viewed_ms', 'tracking_started_ms', 'practice_attempt', 'practice_score', 'practice_max_score',
                        'practice_step_progress')
                    ->when($theoryStepsAvailable, fn ($query) => $query->addSelect('theory_step_progress'))
                    ->when($testsAvailable, fn ($query) => $query->withCount('testAttempts'))
                    ->whereHas('item', $visible)->with($materialColumns),
            ])->get();

        $this->items = $this->topics->flatMap(fn (EnrollmentPlanTopic $topic) => $topic->items);
        $this->topicNumbers = $this->topics->pluck('id')->flip()->map(fn (int $index) => $index + 1);
        $this->current = $this->items->first(
            fn (EnrollmentPlanItem $item) => $item->isRequiredForTopic() && ! $item->hasCompletedOnce(),
        );
        $finalTest = $this->items->first(
            fn (EnrollmentPlanItem $item) => $item->item->type === PlanItemType::Test
                && $item->item->is_final_test && ! $item->hasCompletedOnce(),
        );
        $this->finalTestTopic = $this->topicNumbers->get($finalTest?->enrollment_plan_topic_id);
    }

    public function canOpen(EnrollmentPlanItem $entry): bool
    {
        if ($this->finalTestTopic !== null && $this->topicNumbers[$entry->enrollment_plan_topic_id] > $this->finalTestTopic) {
            return false;
        }

        if ($entry->hasCompletedOnce() || $entry->is($this->current)) {
            return true;
        }

        return ! $entry->isRequiredForTopic() && ($this->current === null
            || $this->items->takeUntil(fn (EnrollmentPlanItem $item) => $item->is($this->current))
                ->contains(fn (EnrollmentPlanItem $item) => $item->is($entry)));
    }

    public function nextAfter(EnrollmentPlanItem $entry): ?EnrollmentPlanItem
    {
        if ($entry->item->isPcOnlyPractice()) {
            return $this->current;
        }

        return $this->items->skipUntil(fn (EnrollmentPlanItem $item) => $item->is($entry))
            ->skip(1)->first(fn (EnrollmentPlanItem $item) => ! $item->item->isPcOnlyPractice() && $this->canOpen($item))
            ?? $this->current;
    }

    public function nextDirectLessonAfter(EnrollmentPlanItem $entry): ?EnrollmentPlanItem
    {
        $next = $this->nextAfter($entry);
        $nextType = $next?->item->type;

        return match ($entry->item->type) {
            PlanItemType::Theory => $nextType === PlanItemType::Practice ? null : $next,
            PlanItemType::Practice => $nextType === PlanItemType::Theory ? null : $next,
            default => $next,
        };
    }

    public function remainingMinutes(?EnrollmentPlanTopic $topic = null): int
    {
        $items = $topic?->requiredItems() ?? $this->items->filter->isRequiredForTopic();
        $remainingMs = $items->reject->hasCompletedOnce()->sum(
            fn (EnrollmentPlanItem $entry) => max(0, $entry->item->expected_minutes * 60_000
                - ($entry->item->type === PlanItemType::Test ? 0 : $entry->viewed_ms)),
        );

        return (int) ceil($remainingMs / 60_000);
    }

    public function currentTopic(): ?EnrollmentPlanTopic
    {
        return $this->topics->firstWhere('id', $this->current?->enrollment_plan_topic_id) ?? $this->topics->last();
    }

    public function navigationTopics(): Collection
    {
        $current = $this->currentTopic();
        $earlier = $this->topics->takeUntil(fn (EnrollmentPlanTopic $topic) => $topic->is($current));
        $upcoming = $this->topics->skip($earlier->count());
        $lastCompleted = $earlier->last(fn (EnrollmentPlanTopic $topic) => $topic->isComplete());

        $featured = collect([$lastCompleted])->filter()->concat($upcoming)->take(3);

        return $earlier->reject(fn (EnrollmentPlanTopic $topic) => $featured->contains('id', $topic->id))
            ->take(-max(0, 3 - $featured->count()))
            ->concat($featured)
            ->unique('id')
            ->sortBy(fn (EnrollmentPlanTopic $topic) => $this->topics->search($topic))
            ->values();
    }

    public function upcomingTopics(): Collection
    {
        $current = $this->currentTopic();

        return $this->topics->skipUntil(fn (EnrollmentPlanTopic $topic) => $topic->is($current))
            ->skip(1)->reject(fn (EnrollmentPlanTopic $topic) => $topic->isComplete());
    }
}
