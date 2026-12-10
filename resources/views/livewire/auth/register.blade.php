<div>
    <h1 class="text-3xl">Створи акаунт</h1>
    <p class="mt-2 text-sm text-muted">Зареєструйся, щоб обрати предмет і розпочати навчання.</p>

    <form wire:submit="register" class="mt-6 space-y-4">
        <x-input label="Ім’я та прізвище" name="name" autocomplete="name" required autofocus />
        <x-input label="Електронна пошта" name="email" type="email" autocomplete="email" required />
        <x-input label="Пароль" name="password" type="password" autocomplete="new-password" required />
        <x-input label="Підтвердження пароля" name="password_confirmation" type="password" autocomplete="new-password" required />

        <x-button class="w-full" target="register">Створити акаунт</x-button>
    </form>

    <p class="mt-5 text-center text-sm text-muted">
        Вже маєш акаунт?
        <a href="{{ route('login') }}" class="text-link" wire:navigate>Увійти</a>
    </p>
</div>
