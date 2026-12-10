<?php

namespace App\Models;

use App\Enums\PlanItemType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

#[Fillable(['type', 'title', 'content', 'expected_minutes', 'is_visible', 'position', 'is_final_test', 'test_question_count', 'is_pc_only'])]
class SubjectPlanItem extends Model
{
    public const PRACTICE_CODE_LIMIT = 200_000;

    protected function casts(): array
    {
        return [
            'type' => PlanItemType::class,
            'is_visible' => 'boolean',
            'is_final_test' => 'boolean',
            'test_question_count' => 'integer',
            'is_pc_only' => 'boolean',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(SubjectTopic::class, 'subject_topic_id');
    }

    public function theorySteps(): HasMany
    {
        return $this->hasMany(TheoryStep::class)->orderBy('position')->orderBy('id');
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class)->withPivot('position')->orderByPivot('position');
    }

    /**
     * Attach the named skills in the given order, creating the subject's new skills
     * and removing skills that no material uses any more.
     *
     * @param  list<string>  $names  Names already normalized with Skill::normalizeNames().
     */
    public function syncSkills(array $names): void
    {
        $existing = Skill::query()->where('subject_id', $this->subject_id)->get()
            ->keyBy(fn (Skill $skill) => mb_strtolower($skill->name));
        $attached = [];

        foreach (array_values($names) as $index => $name) {
            $skill = $existing->get(mb_strtolower($name));
            if (! $skill) {
                $skill = new Skill(['name' => $name]);
                $skill->subject_id = $this->subject_id;
                $skill->save();
            }

            $attached[$skill->id] = ['position' => $index + 1];
        }

        $this->skills()->sync($attached);
        Skill::query()->where('subject_id', $this->subject_id)->whereDoesntHave('planItems')->delete();
    }

    public function updateTheorySteps(array $steps): void
    {
        $existing = $this->theorySteps()->get()->keyBy('id');
        $retained = [];

        foreach (array_values($steps) as $index => $step) {
            $fields = Arr::except($step, ['id']) + ['position' => $index + 1];
            $entry = $existing->get($step['id'] ?? '');
            if ($entry) {
                $entry->update($fields);
            } else {
                $entry = $this->theorySteps()->create($fields);
            }

            $retained[] = $entry->id;
        }

        $this->theorySteps()->whereNotIn('id', $retained)->delete();
    }

    public function testQuestions(): array
    {
        return json_decode($this->content, true) ?? [];
    }

    public function practiceCode(): array
    {
        return json_decode($this->content, true) ?? [];
    }

    public function practiceSteps(): array
    {
        return $this->type === PlanItemType::Practice ? ($this->practiceCode()['steps'] ?? []) : [];
    }

    public function isPcOnlyPractice(): bool
    {
        return $this->type === PlanItemType::Practice && $this->is_pc_only;
    }
}
