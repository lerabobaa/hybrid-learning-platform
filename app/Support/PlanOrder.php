<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanOrder
{
    // The caller locks the subject or enrollment that owns these positions.
    public static function move(HasMany $source, HasMany $destination, Model $entry, int $position): void
    {
        $siblings = $destination->get()->reject(fn (Model $sibling) => $sibling->is($entry))->values();
        $siblings->splice($position - 1, 0, [$entry]);

        foreach ($siblings as $index => $sibling) {
            $sibling->position = $index + 1;
            $destination->save($sibling);
        }

        if (! $source->getParent()->is($destination->getParent())) {
            foreach ($source->get() as $index => $sibling) {
                $sibling->position = $index + 1;
                $sibling->save();
            }
        }
    }
}
