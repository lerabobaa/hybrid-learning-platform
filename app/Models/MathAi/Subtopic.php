<?php

namespace App\Models\MathAi;

use App\Support\MathAi\MathMarkdown;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\HtmlString;

#[Table('mathai_subtopics')]
#[Fillable(['topic_id', 'slug', 'title', 'summary', 'cheat_sheet', 'lesson_url', 'interactive_type', 'position'])]
class Subtopic extends Model
{
    /**
     * Interactive formats planned for the future, shown as a placeholder for now.
     */
    public const INTERACTIVE_TYPES = [
        'graph' => 'Інтерактивний графік',
        'unit_circle' => 'Одиничне коло',
        'model_3d' => '3D-модель',
        'simulator' => 'Тренажер',
    ];

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function cheatSheetHtml(): HtmlString
    {
        return MathMarkdown::render($this->cheat_sheet ?? '');
    }

    public function interactiveLabel(): ?string
    {
        return self::INTERACTIVE_TYPES[$this->interactive_type] ?? null;
    }
}
