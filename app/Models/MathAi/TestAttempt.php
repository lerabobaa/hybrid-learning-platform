<?php

namespace App\Models\MathAi;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mathai_test_attempts')]
#[Fillable(['user_id', 'topic_id', 'task_ids', 'current_index', 'score', 'max_score', 'started_at', 'finished_at'])]
class TestAttempt extends Model
{
    protected function casts(): array
    {
        return [
            'task_ids' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(TestAnswer::class, 'attempt_id');
    }

    public function scopeFinished(Builder $query): void
    {
        $query->whereNotNull('finished_at');
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    public function percentage(): int
    {
        return $this->max_score > 0 ? (int) round($this->score / $this->max_score * 100) : 0;
    }
}
