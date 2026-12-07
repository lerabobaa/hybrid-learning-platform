<?php

namespace App\Livewire\Concerns;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared, rate-limited credential check used by the student and admin login pages.
 */
trait AttemptsLogin
{
    public string $email = '';

    public string $password = '';

    public bool $remember = false;

    /**
     * Maximum failed attempts per email + IP before the form is locked for a minute.
     */
    protected int $maxAttempts = 5;

    /**
     * Validate the form and log in through the given guard, or throw a validation error.
     *
     * @throws ValidationException
     */
    protected function attemptLogin(string $guard): void
    {
        $this->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $throttleKey = $guard.'|'.Str::transliterate(Str::lower($this->email).'|'.request()->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, $this->maxAttempts)) {
            event(new Lockout(request()));

            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => __('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ]);
        }

        $credentials = ['email' => Str::lower($this->email), 'password' => $this->password];

        if (! Auth::guard($guard)->attempt($credentials, $this->remember)) {
            RateLimiter::hit($throttleKey);

            $this->reset('password');

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        RateLimiter::clear($throttleKey);

        Session::regenerate();
    }
}
