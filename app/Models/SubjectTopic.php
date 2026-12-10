<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'position'])]
class SubjectTopic extends Model
{
    public $timestamps = false;

    public function items(): HasMany
    {
        return $this->hasMany(SubjectPlanItem::class)->orderBy('position')->orderBy('id');
    }
}
