<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminAccountController extends Controller
{
    public function index(): View
    {
        return view('admin.accounts.index', [
            'admins' => Admin::orderBy('name')->orderBy('id')->get(['id', 'name', 'email']),
        ]);
    }

    public function create(): View
    {
        return view('admin.accounts.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateProfile($request);
        $data['password'] = Hash::make($data['password']);

        $this->saveProfile(new Admin, $data);

        return to_route('admin.accounts')->with('status', 'Адміністратора створено.');
    }

    public function edit(Request $request, ?Admin $admin = null): View|RedirectResponse
    {
        $signedInAdmin = $request->user('admin');

        if ($admin?->is($signedInAdmin)) {
            return to_route('admin.settings');
        }

        return view('admin.accounts.edit', [
            'admin' => $admin ?? $signedInAdmin,
            'ownAccount' => $admin === null,
        ]);
    }

    public function update(Request $request, ?Admin $admin = null): RedirectResponse
    {
        $signedInAdmin = $request->user('admin');
        $admin ??= $signedInAdmin;

        $this->saveProfile($admin, $this->validateProfile($request, $admin));

        return $this->redirectToProfile($admin, $signedInAdmin)->with('profileStatus', 'Профіль збережено.');
    }

    public function updatePassword(Request $request, ?Admin $admin = null): RedirectResponse
    {
        $signedInAdmin = $request->user('admin');
        $admin ??= $signedInAdmin;
        $rules = ['password' => $this->passwordRules()];

        if ($admin->is($signedInAdmin)) {
            $rules['current_password'] = ['bail', 'required', 'string', 'current_password:admin'];
        }

        $data = $request->validate($rules);

        $admin->password = Hash::make($data['password']);
        $admin->setRememberToken(Str::random(60));
        $admin->save();

        return $this->redirectToProfile($admin, $signedInAdmin)->with('passwordStatus', 'Пароль змінено.');
    }

    /** @return array<string, string> */
    private function validateProfile(Request $request, ?Admin $admin = null): array
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['bail', 'required', 'string', 'email', 'max:255', Rule::unique(Admin::class, 'email')->ignore($admin)],
        ];

        if ($admin === null) {
            $rules['password'] = $this->passwordRules();
        }

        return $request->validate($rules);
    }

    private function passwordRules(): array
    {
        $rules = ['bail', 'required', 'string', 'confirmed', Password::defaults()];

        if (config('hashing.driver') === 'bcrypt') {
            $limit = min(72, (int) (config('hashing.bcrypt.limit') ?: 72));

            $rules[] = function (string $attribute, string $value, Closure $fail) use ($limit): void {
                if (strlen($value) > $limit || str_contains($value, "\0")) {
                    $fail("Пароль має містити щонайбільше {$limit} байтів і не може містити нульовий символ.");
                }
            };
        }

        return $rules;
    }

    /** @param array<string, string> $data */
    private function saveProfile(Admin $admin, array $data): void
    {
        try {
            $admin->fill($data)->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique')]);
        }
    }

    private function redirectToProfile(Admin $admin, Admin $signedInAdmin): RedirectResponse
    {
        return $admin->is($signedInAdmin)
            ? to_route('admin.settings')
            : to_route('admin.accounts.edit', $admin);
    }
}
