<?php

namespace App\Models\MathAi;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('mathai_topics')]
#[Fillable(['slug', 'title', 'description', 'position'])]
class Topic extends Model
{
    public function subtopics(): HasMany
    {
        return $this->hasMany(Subtopic::class)->orderBy('position')->orderBy('id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('position')->orderBy('id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(TestAttempt::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Maximum test score with the current set of tasks.
     */
    public function maxScore(): int
    {
        return $this->tasks->sum(fn (Task $task) => $task->maxPoints());
    }
}
