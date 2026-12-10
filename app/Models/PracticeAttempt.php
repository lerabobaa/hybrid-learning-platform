<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['number', 'progress', 'step_progress', 'score', 'max_score', 'total_viewed_ms', 'completed_at'])]
class PracticeAttempt extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['completed_at' => 'immutable_datetime', 'step_progress' => 'array'];
    }
}
