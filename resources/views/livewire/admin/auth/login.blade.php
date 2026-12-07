<div>
    <span class="inline-flex rounded bg-slate-900 px-2 py-0.5 text-xs font-medium text-white">Administration</span>
    <h1 class="mt-3 text-2xl font-semibold tracking-tight">Admin sign in</h1>
    <p class="mt-1 text-sm text-slate-500">Restricted area. Accounts are issued by the platform operator.</p>

    <form wire:submit="login" class="mt-8 space-y-5">
        <x-input label="Email" name="email" type="email" autocomplete="username" required autofocus />
        <x-input label="Password" name="password" type="password" autocomplete="current-password" required />

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" wire:model="remember" class="size-4 rounded border-slate-300 accent-indigo-600">
            Keep me signed in
        </label>

        <x-button class="w-full bg-slate-900 hover:bg-slate-800" target="login">Sign in</x-button>
    </form>
</div>
