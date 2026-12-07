<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LogoutController extends Controller
{
    public function student(Request $request): RedirectResponse
    {
        return $this->logout($request, 'web', 'admin', route('home'));
    }

    public function admin(Request $request): RedirectResponse
    {
        return $this->logout($request, 'admin', 'web', route('admin.login'));
    }

    /**
     * Log out of one guard without ending a session that is still signed in on the other one.
     */
    protected function logout(Request $request, string $guard, string $otherGuard, string $redirectTo): RedirectResponse
    {
        Auth::guard($guard)->logout();

        if (Auth::guard($otherGuard)->check()) {
            $request->session()->regenerate(destroy: true);
        } else {
            $request->session()->invalidate();
        }

        $request->session()->regenerateToken();

        return redirect($redirectTo);
    }
}
