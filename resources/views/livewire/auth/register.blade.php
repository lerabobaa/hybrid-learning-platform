<div>
    <h1 class="text-2xl font-semibold tracking-tight">Create your account</h1>
    <p class="mt-1 text-sm text-slate-500">Join as a student to get access to your learning space.</p>

    <form wire:submit="register" class="mt-8 space-y-5">
        <x-input label="Full name" name="name" autocomplete="name" required autofocus />
        <x-input label="Email" name="email" type="email" autocomplete="email" required />
        <x-input label="Password" name="password" type="password" autocomplete="new-password" required />
        <x-input label="Confirm password" name="password_confirmation" type="password" autocomplete="new-password" required />

        <x-button class="w-full" target="register">Create account</x-button>
    </form>

    <p class="mt-6 text-center text-sm text-slate-500">
        Already have an account?
        <a href="{{ route('login') }}" class="font-medium text-indigo-600 hover:text-indigo-500" wire:navigate>Log in</a>
    </p>
</div>
