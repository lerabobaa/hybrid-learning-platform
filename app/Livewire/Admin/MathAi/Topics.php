<?php

namespace App\Livewire\Admin\MathAi;

use App\Models\MathAi\Topic;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Уроки')]
class Topics extends Component
{
    public function render()
    {
        return view('livewire.admin.mathai.topics', [
            'topics' => Topic::withCount(['subtopics', 'tasks'])->orderBy('position')->orderBy('id')->get(),
        ]);
    }
}
