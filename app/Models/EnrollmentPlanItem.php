<?php

namespace App\Models;

use App\Enums\PlanItemType;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Fillable(['subject_enrollment_id', 'subject_plan_item_id', 'position'])]
class EnrollmentPlanItem extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'completed_at' => 'immutable_datetime',
            'practice_attempt' => 'integer',
            'practice_step_progress' => 'array',
            'theory_step_progress' => 'array',
        ];
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(SubjectPlanItem::class, 'subject_plan_item_id');
    }

    public function planTopic(): BelongsTo
    {
        return $this->belongsTo(EnrollmentPlanTopic::class, 'enrollment_plan_topic_id');
    }

    public function practiceAttempts(): HasMany
    {
        return $this->hasMany(PracticeAttempt::class)->orderBy('number');
    }

    public function testAttempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function latestTestAttempt(): HasOne
    {
        return $this->hasOne(TestAttempt::class)->latestOfMany();
    }

    public function isRequiredForTopic(): bool
    {
        return match ($this->item->type) {
            PlanItemType::Practice => ! $this->item->isPcOnlyPractice(),
            PlanItemType::Test => $this->item->is_final_test,
            default => true,
        };
    }

    public function hasCompletedOnce(): bool
    {
        return $this->completed_at !== null || $this->practice_attempt > 1;
    }

    public function hasStarted(): bool
    {
        return $this->tracking_started_ms !== null
            || $this->viewed_ms > 0
            || filled($this->theory_step_progress)
            || $this->hasCompletedOnce()
            || $this->test_attempts_count > 0;
    }

    public function completedPracticeAttempts(): int
    {
        return $this->practice_attempt - 1 + (int) ($this->completed_at !== null);
    }

    public function completedPracticePercent(): ?int
    {
        if (! $this->completed_at || $this->practice_score === null || $this->practice_max_score <= 0) {
            return null;
        }

        // Scores are stored to four decimal places. Use integer arithmetic at the tier boundaries.
        $score = (int) round($this->practice_score * 10_000);
        $max = (int) round($this->practice_max_score * 10_000);

        return intdiv($score * 100, $max);
    }

    public function currentTheoryStep(Collection $steps): ?TheoryStep
    {
        if ($this->completed_at) {
            return null;
        }

        return $steps->first(fn (TheoryStep $step) => ! $this->hasCompletedTheoryStep($step));
    }

    public function hasCompletedTheoryStep(TheoryStep $step): bool
    {
        return $this->completed_at !== null || isset($this->theory_step_progress[$step->id]['completed_at']);
    }

    public function recordTheoryViewing(TheoryStep $step, string $token, int $visibleMs): void
    {
        $previous = $this->viewed_ms;
        $this->recordViewing($token, $visibleMs);
        $elapsed = $this->viewed_ms - $previous;

        if ($elapsed > 0) {
            $progress = $this->theory_step_progress ?? [];
            $progress[$step->id]['viewed_ms'] = ($progress[$step->id]['viewed_ms'] ?? 0) + $elapsed;
            $this->theory_step_progress = $progress;
            $this->save();
        }
    }

    public function completeTheoryStep(TheoryStep $step): void
    {
        $progress = $this->theory_step_progress ?? [];
        $progress[$step->id]['completed_at'] = now()->toISOString();
        $this->theory_step_progress = $progress;
        $this->clearTracking();
        $this->save();
    }

    public function showRouteName(): string
    {
        return match ($this->item->type) {
            PlanItemType::Practice => 'subjects.practice.show',
            PlanItemType::Test => 'subjects.test.show',
            default => 'subjects.theory.show',
        };
    }

    public function startTracking(string $token): void
    {
        if ($this->completed_at || $this->tracking_token === $token) {
            return;
        }

        $this->tracking_token = $token;
        $this->tracking_started_ms = now()->getTimestampMs();
        $this->tracking_reported_ms = 0;
        $this->save();
    }

    public function recordViewing(string $token, int $visibleMs): void
    {
        if ($this->completed_at || $this->tracking_token !== $token) {
            return;
        }

        // Cumulative reports let retries and overlapping requests arrive in any order.
        $elapsedMs = now()->getTimestampMs() - $this->tracking_started_ms;
        $report = min($visibleMs, $elapsedMs);

        if ($report > $this->tracking_reported_ms) {
            $this->recordStudyPeriod(
                $this->tracking_started_ms + $this->tracking_reported_ms,
                $this->tracking_started_ms + $report,
            );
            $this->tracking_reported_ms = $report;
            $this->save();
        }
    }

    public function recordStudyPeriod(int $startMs, int $end): void
    {
        $timezone = config('learning.timezone');
        $start = CarbonImmutable::createFromTimestampMs($startMs, $timezone);
        $this->viewed_ms += max(0, $end - $startMs);

        while ($start->getTimestampMs() < $end) {
            $nextDay = $start->addDay()->startOfDay();
            $viewedMs = min($end, $nextDay->getTimestampMs()) - $start->getTimestampMs();
            $key = ['enrollment_plan_item_id' => $this->id, 'study_date' => $start->toDateString()];

            // The tracking transaction already holds the plan item lock.
            if (! DB::table('plan_study_days')->where($key)->increment('viewed_ms', $viewedMs)) {
                DB::table('plan_study_days')->insert($key + ['viewed_ms' => $viewedMs]);
            }

            $start = $nextDay;
        }
    }

    public function isBelowExpectedTime(): bool
    {
        return $this->viewed_ms < $this->item->expected_minutes * 45_000;
    }

    public function complete(?CarbonImmutable $at = null): void
    {
        $this->completed_at = $at ?? now();
        $this->clearTracking();
        $this->save();
    }

    private function clearTracking(): void
    {
        $this->tracking_token = null;
        $this->tracking_started_ms = null;
        $this->tracking_reported_ms = 0;
    }

    public function restartPractice(): void
    {
        $this->practiceAttempts()->create([
            'number' => $this->practice_attempt,
            'progress' => $this->practice_progress,
            'step_progress' => $this->practice_step_progress,
            'score' => $this->practice_score,
            'max_score' => $this->practice_max_score,
            'total_viewed_ms' => $this->viewed_ms,
            'completed_at' => $this->completed_at,
        ]);

        $this->practice_attempt++;
        $this->practice_progress = null;
        $this->practice_step_progress = null;
        $this->practice_score = null;
        $this->practice_max_score = null;
        $this->completed_at = null;
        $this->save();
    }
}
