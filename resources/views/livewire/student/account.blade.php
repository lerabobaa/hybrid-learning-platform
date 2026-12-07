<div class="space-y-8">
    <div>
        <h1 class="text-2xl font-semibold tracking-tight">Account</h1>
        <p class="mt-1 text-slate-500">Student since {{ $user->created_at->format('F j, Y') }}</p>
    </div>

    <section class="grid gap-6 rounded-2xl border border-slate-200 bg-white p-6 md:grid-cols-3">
        <div>
            <h2 class="font-semibold">Profile</h2>
            <p class="mt-1 text-sm text-slate-500">Your name and the email address you log in with.</p>
        </div>

        <form wire:submit="updateProfile" class="space-y-5 md:col-span-2">
            <x-input label="Full name" name="name" autocomplete="name" required />
            <x-input label="Email" name="email" type="email" autocomplete="email" required />

            <div class="flex items-center gap-4">
                <x-button target="updateProfile">Save</x-button>
                @if ($profileStatus)
                    <p class="text-sm text-emerald-600" role="status">{{ $profileStatus }}</p>
                @endif
            </div>
        </form>
    </section>

    <section class="grid gap-6 rounded-2xl border border-slate-200 bg-white p-6 md:grid-cols-3">
        <div>
            <h2 class="font-semibold">Password</h2>
            <p class="mt-1 text-sm text-slate-500">Use a long password you don't use anywhere else.</p>
        </div>

        <form wire:submit="updatePassword" class="space-y-5 md:col-span-2">
            <x-input label="Current password" name="current_password" type="password" autocomplete="current-password" required />
            <x-input label="New password" name="password" type="password" autocomplete="new-password" required />
            <x-input label="Confirm new password" name="password_confirmation" type="password" autocomplete="new-password" required />

            <div class="flex items-center gap-4">
                <x-button target="updatePassword">Update password</x-button>
                @if ($passwordStatus)
                    <p class="text-sm text-emerald-600" role="status">{{ $passwordStatus }}</p>
                @endif
            </div>
        </form>
    </section>
</div>
