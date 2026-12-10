<?php

namespace App\Livewire\Admin\Auth;

use App\Livewire\Concerns\AttemptsLogin;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Separate sign-in page for administrators (guard: "admin").
 */
#[Layout('layouts::guest')]
#[Title('Вхід для адміністраторів')]
class Login extends Component
{
    use AttemptsLogin;

    public function login(): void
    {
        $this->attemptLogin('admin');

        Auth::guard('admin')->user()->forceFill(['last_login_at' => now()])->save();

        $this->redirectIntended(route('admin.dashboard'), navigate: true);
    }

    public function render()
    {
        return view('livewire.admin.auth.login');
    }
}
