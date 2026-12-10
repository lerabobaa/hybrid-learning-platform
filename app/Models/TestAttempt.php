<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['number', 'questions', 'answers', 'flagged', 'started_at', 'expires_at', 'max_score'])]
class TestAttempt extends Model
{
    public const PASS_PERCENT = 60;

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'answers' => 'array',
            'flagged' => 'array',
            'started_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'finished_at' => 'immutable_datetime',
            'passed' => 'boolean',
        ];
    }

    public function hasExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->expires_at);
    }

    public function percentage(): int
    {
        // Flooring keeps a failed score below the displayed pass threshold.
        return intdiv($this->score * 100, $this->max_score);
    }

    public function finish(EnrollmentPlanItem $entry): void
    {
        if ($this->finished_at) {
            return;
        }

        $answers = $this->answers;
        $score = 0;
        foreach ($this->questions as $index => $question) {
            $score += (int) (($answers[$index] ?? null) === $question['correct_option']);
        }

        $finishedAt = $this->hasExpired() ? $this->expires_at : now()->toImmutable();
        $this->finished_at = $finishedAt;
        $this->score = $score;
        $this->passed = $score * 100 >= $this->max_score * self::PASS_PERCENT;
        $this->save();

        $entry->recordStudyPeriod($this->started_at->getTimestampMs(), $finishedAt->getTimestampMs());
        if ($this->passed) {
            $entry->complete($finishedAt);
        } else {
            $entry->save();
        }
    }
}
