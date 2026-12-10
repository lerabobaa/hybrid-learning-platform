<div>
    <h1 class="text-3xl">Вхід</h1>
    <p class="mt-2 text-sm text-muted">Увійди, щоб переглянути доступні предмети.</p>

    <form wire:submit="login" class="mt-6 space-y-4">
        <x-input label="Електронна пошта" name="email" type="email" autocomplete="email" required autofocus />
        <x-input label="Пароль" name="password" type="password" autocomplete="current-password" required />

        <label class="flex min-h-8 items-center gap-2 text-sm text-muted">
            <input type="checkbox" wire:model="remember" class="size-4 accent-ink">
            Запам’ятати мене
        </label>

        <x-button class="w-full" target="login">Увійти</x-button>
    </form>

    <p class="mt-5 text-center text-sm text-muted">
        Ще не маєш акаунта?
        <a href="{{ route('register') }}" class="text-link" wire:navigate>Зареєструватися</a>
    </p>
</div>
