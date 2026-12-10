<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

#[Fillable(['position', 'title', 'summary', 'button_label', 'html', 'css', 'javascript'])]
class TheoryStep extends Model
{
    use HasUuids;

    public const MAX_STEPS = 30;

    public const MAX_SUMMARY_LENGTH = 800;

    public $timestamps = false;

    public static function storageAvailable(): bool
    {
        // The Docker app mounts the working tree before migrations are run.
        return once(fn () => Schema::hasTable('theory_steps')
            && Schema::hasColumn('enrollment_plan_items', 'theory_step_progress'));
    }

    public function usesCustomCode(): bool
    {
        return filled($this->css) || filled($this->javascript);
    }
}
