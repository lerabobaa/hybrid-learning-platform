<?php

namespace App\Support\MathAi;

use App\Models\MathAi\SubtopicView;
use App\Models\MathAi\TestAttempt;
use App\Models\MathAi\Topic;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Per-topic progress of one student: subtopics opened and test results.
 */
class StudentProgress
{
    /**
     * @param  Collection<int, Topic>  $topics  topics with subtopics loaded
     * @param  Collection<int, TestAttempt>  $attempts  all of the student's attempts
     * @param  Collection<int, int>  $viewedSubtopicIds
     */
    public function __construct(
        public readonly Collection $topics,
        private readonly Collection $attempts,
        private readonly Collection $viewedSubtopicIds,
    ) {}

    public static function for(User $user): self
    {
        return new self(
            Topic::with('subtopics:id,topic_id')->orderBy('position')->orderBy('id')->get(),
            TestAttempt::where('user_id', $user->id)->latest('started_at')->latest('id')->get(),
            SubtopicView::where('user_id', $user->id)->pluck('subtopic_id'),
        );
    }

    /**
     * @return array{
     *     topic: Topic,
     *     subtopics_total: int,
     *     subtopics_viewed: int,
     *     attempts: int,
     *     best: ?TestAttempt,
     *     last: ?TestAttempt,
     *     in_progress: ?TestAttempt,
     * }
     */
    public function forTopic(Topic $topic): array
    {
        $topic = $this->topics->firstWhere('id', $topic->id) ?? $topic->loadMissing('subtopics:id,topic_id');
        $attempts = $this->attempts->where('topic_id', $topic->id);
        $finished = $attempts->filter->isFinished();

        return [
            'topic' => $topic,
            'subtopics_total' => $topic->subtopics->count(),
            'subtopics_viewed' => $topic->subtopics->pluck('id')->intersect($this->viewedSubtopicIds)->count(),
            'attempts' => $finished->count(),
            'best' => $finished->sortByDesc(fn (TestAttempt $attempt) => [$attempt->percentage(), $attempt->finished_at])->first(),
            'last' => $finished->sortByDesc('finished_at')->first(),
            'in_progress' => $attempts->reject->isFinished()->first(),
        ];
    }

    /**
     * @return Collection<int, array>
     */
    public function all(): Collection
    {
        return $this->topics->map(fn (Topic $topic) => $this->forTopic($topic));
    }

    public function hasViewed(int $subtopicId): bool
    {
        return $this->viewedSubtopicIds->contains($subtopicId);
    }
}
