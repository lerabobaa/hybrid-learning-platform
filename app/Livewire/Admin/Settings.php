<?php

namespace App\Livewire\Admin;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Placeholder for platform-wide configuration.
 */
#[Layout('layouts::admin')]
#[Title('Settings')]
class Settings extends Component
{
    public function render()
    {
        return view('livewire.admin.settings');
    }
}
