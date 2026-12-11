<?php

namespace App\Models\MathAi;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Records that a student opened a subtopic (first visit).
 */
#[Table('mathai_subtopic_views')]
#[Fillable(['user_id', 'subtopic_id'])]
class SubtopicView extends Model
{
    //
}
