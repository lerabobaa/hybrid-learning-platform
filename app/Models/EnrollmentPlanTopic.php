<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['subject_topic_id', 'position'])]
class EnrollmentPlanTopic extends Model
{
    public $timestamps = false;

    public function topic(): BelongsTo
    {
        return $this->belongsTo(SubjectTopic::class, 'subject_topic_id');
    }

    public function requiredItems(): Collection
    {
        return $this->items->filter->isRequiredForTopic();
    }

    public function isComplete(): bool
    {
        return $this->requiredItems()->every->hasCompletedOnce();
    }

    public function items(): HasMany
    {
        return $this->hasMany(EnrollmentPlanItem::class)->orderBy('position')->orderBy('id');
    }
}
