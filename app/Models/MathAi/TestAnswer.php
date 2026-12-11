<?php

namespace App\Models\MathAi;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A student's answer to one task within an attempt.
 *
 * Points are awarded for the first try only; after a wrong first try the student sees a hint and may try once more.
 */
#[Table('mathai_test_answers')]
#[Fillable(['attempt_id', 'task_id', 'response', 'tries', 'is_correct', 'correct_first_try', 'points'])]
class TestAnswer extends Model
{
    public const MAX_TRIES = 2;

    protected function casts(): array
    {
        return [
            'response' => 'json',
            'is_correct' => 'boolean',
            'correct_first_try' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(TestAttempt::class, 'attempt_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /**
     * Whether the student may still change this answer.
     */
    public function canRetry(): bool
    {
        return ! $this->is_correct && $this->tries < self::MAX_TRIES;
    }
}
