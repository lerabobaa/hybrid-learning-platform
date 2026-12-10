<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

#[Fillable(['name'])]
class Skill extends Model
{
    public const MAX_PER_ITEM = 12;

    public const MAX_NAME_LENGTH = 80;

    public static function storageAvailable(): bool
    {
        // The Docker app mounts the working tree before migrations are run.
        return once(fn () => Schema::hasTable('skill_subject_plan_item'));
    }

    /**
     * Trim the names, drop empty ones and keep the first spelling of case-insensitive duplicates.
     *
     * @param  array<int, string|null>  $names
     * @return list<string>
     */
    public static function normalizeNames(array $names): array
    {
        return Collection::make($names)
            ->map(fn (?string $name) => Str::squish((string) $name))
            ->filter()
            ->unique(fn (string $name) => mb_strtolower($name))
            ->values()
            ->all();
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function planItems(): BelongsToMany
    {
        return $this->belongsToMany(SubjectPlanItem::class);
    }
}
