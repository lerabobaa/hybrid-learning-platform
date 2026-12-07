<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'totalStudents' => User::count(),
            'newThisWeek' => User::where('created_at', '>=', now()->subDays(7))->count(),
            'newToday' => User::where('created_at', '>=', now()->startOfDay())->count(),
            'recentStudents' => User::latest()->latest('id')->limit(5)->get(),
        ]);
    }
}
