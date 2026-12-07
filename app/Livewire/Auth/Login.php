<?php

namespace App\Livewire\Auth;

use App\Livewire\Concerns\AttemptsLogin;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::guest')]
#[Title('Log in')]
class Login extends Component
{
    use AttemptsLogin;

    public function login(): void
    {
        $this->attemptLogin('web');

        $this->redirectIntended(route('dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.auth.login');
    }
}
