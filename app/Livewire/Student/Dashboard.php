<?php

namespace App\Livewire\Student;

use App\Models\Subject;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Предмети')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.student.dashboard', ['subjects' => Subject::orderBy('title')->get()]);
    }
}
