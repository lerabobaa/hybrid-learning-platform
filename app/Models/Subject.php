<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['title', 'description', 'icon_path'])]
class Subject extends Model
{
    public function topics(): HasMany
    {
        return $this->hasMany(SubjectTopic::class)->orderBy('position')->orderBy('id');
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(SubjectPlanItem::class);
    }

    public function skills(): HasMany
    {
        return $this->hasMany(Skill::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(SubjectEnrollment::class);
    }

    public function iconUrl(): string
    {
        return Storage::disk('public')->url($this->icon_path);
    }
}
