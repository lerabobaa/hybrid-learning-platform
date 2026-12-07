<div>
    <h1 class="text-2xl font-semibold tracking-tight">Welcome back</h1>
    <p class="mt-1 text-sm text-slate-500">Log in to continue learning.</p>

    <form wire:submit="login" class="mt-8 space-y-5">
        <x-input label="Email" name="email" type="email" autocomplete="email" required autofocus />
        <x-input label="Password" name="password" type="password" autocomplete="current-password" required />

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" wire:model="remember" class="size-4 rounded border-slate-300 accent-indigo-600">
            Remember me
        </label>

        <x-button class="w-full" target="login">Log in</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        New here?
        <a href="{{ route('register') }}" class="font-medium text-indigo-600 hover:text-indigo-500" wire:navigate>Create an account</a>
    </p>
</div>
