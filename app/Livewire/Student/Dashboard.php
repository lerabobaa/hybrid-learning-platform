<?php

namespace App\Livewire\Student;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * The student's home page. Lessons and other learning content will live here.
 */
#[Layout('layouts::app')]
#[Title('My learning')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.student.dashboard');
    }
}
