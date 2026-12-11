<?php

namespace App\Livewire\Student\MathAi;

use App\Support\MathAi\StudentProgress;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Student lessons page: the MATH AI topics.
 */
#[Layout('layouts::app')]
#[Title('Уроки')]
class Topics extends Component
{
    public function render()
    {
        return view('livewire.student.mathai.topics', [
            'progress' => StudentProgress::for(Auth::user())->all(),
        ]);
    }
}
