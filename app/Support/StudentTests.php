<?php

namespace App\Support;

use App\Enums\PlanItemType;
use App\Models\EnrollmentPlanItem;
use App\Models\SubjectEnrollment;
use App\Models\TestAttempt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class StudentTests
{
    public static function storageAvailable(): bool
    {
        // Mounted source can change before the container has run its migrations.
        return once(fn () => Schema::hasTable('test_attempts'));
    }

    public static function start(EnrollmentPlanItem $entry, ?TestAttempt $previous): void
    {
        $material = $entry->item;
        $bank = collect($material->testQuestions())->shuffle();
        $count = $material->test_question_count;
        abort_unless($count > 0 && $bank->count() >= $count, 404);

        $previousIds = $previous ? array_column($previous->questions, 'id') : [];
        if ($previousIds !== []) {
            // Use as many questions outside the last draw as the bank allows.
            $bank = $bank->sortBy(fn (array $question) => in_array($question['id'], $previousIds, true));
        }

        $questions = $bank->take($count)->shuffle()->values()->all();
        if ($count > 1 && array_column($questions, 'id') === $previousIds) {
            $questions[] = array_shift($questions);
        }

        $start = now()->startOfSecond();
        $entry->testAttempts()->create([
            'number' => ($previous?->number ?? 0) + 1,
            'questions' => $questions,
            'answers' => [],
            'flagged' => [],
            'started_at' => $start,
            'expires_at' => $start->copy()->addMinutes($material->expected_minutes),
            'max_score' => $count,
        ]);
    }

    public static function finishExpired(SubjectEnrollment $enrollment): void
    {
        if (! self::storageAvailable()) {
            return;
        }

        $expired = fn ($query) => $query->whereNull('finished_at')->where('expires_at', '<=', now());
        $entries = $enrollment->planItems()->whereHas('testAttempts', $expired)
            ->whereHas('item', fn ($query) => $query->where('type', PlanItemType::Test->value))->pluck('id');

        if ($entries->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($enrollment, $entries, $expired) {
            if (! $enrollment->newQuery()->lockForUpdate()->find($enrollment->id)) {
                return;
            }

            foreach ($enrollment->planItems()->whereKey($entries)->lockForUpdate()->get() as $entry) {
                $entry->testAttempts()->where($expired)->first()?->finish($entry);
            }
        }, 3);
    }
}
