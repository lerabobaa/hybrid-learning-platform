<div>
    <p class="tag tag-ink mb-3">Адміністрування</p>
    <h1 class="text-3xl">Вхід для адміністраторів</h1>

    <form wire:submit="login" class="mt-6 space-y-4">
        <x-input label="Електронна пошта" name="email" type="email" autocomplete="username" required autofocus />
        <x-input label="Пароль" name="password" type="password" autocomplete="current-password" required />

        <label class="flex min-h-8 items-center gap-2 text-sm text-muted">
            <input type="checkbox" wire:model="remember" class="size-4 accent-ink">
            Запам’ятати мене
        </label>

        <x-button class="w-full" target="login">Увійти</x-button>
    </form>
</div>
