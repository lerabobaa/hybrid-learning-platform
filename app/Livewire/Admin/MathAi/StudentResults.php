<?php

namespace App\Livewire\Admin\MathAi;

use App\Models\MathAi\TestAttempt;
use App\Models\User;
use App\Support\MathAi\StudentProgress;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * One student's MATH AI progress and every test attempt with its answers.
 */
#[Layout('layouts::admin')]
class StudentResults extends Component
{
    public User $student;

    public function mount(User $student): void
    {
        $this->student = $student;
    }

    public function render()
    {
        return view('livewire.admin.mathai.student-results', [
            'progress' => StudentProgress::for($this->student)->all(),
            'attempts' => TestAttempt::with('answers.task')
                ->where('user_id', $this->student->id)
                ->latest('started_at')
                ->latest('id')
                ->get()
                ->groupBy('topic_id'),
        ])->title($this->student->name);
    }
}
