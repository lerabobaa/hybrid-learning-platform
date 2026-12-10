<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['subject_id', 'started_at'])]
class SubjectEnrollment extends Model
{
    public $timestamps = false;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function planTopics(): HasMany
    {
        return $this->hasMany(EnrollmentPlanTopic::class)->orderBy('position')->orderBy('id');
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(EnrollmentPlanItem::class);
    }

    public function copyPlanFrom(Subject $subject): void
    {
        foreach ($subject->topics()->with('items:id,subject_topic_id,position')->get() as $topic) {
            $planTopic = $this->planTopics()->create([
                'subject_topic_id' => $topic->id,
                'position' => $topic->position,
            ]);

            $planTopic->items()->createMany($topic->items->map(fn (SubjectPlanItem $item) => [
                'subject_enrollment_id' => $this->id,
                'subject_plan_item_id' => $item->id,
                'position' => $item->position,
            ]));
        }
    }

    protected function casts(): array
    {
        return ['started_at' => 'immutable_datetime'];
    }
}
