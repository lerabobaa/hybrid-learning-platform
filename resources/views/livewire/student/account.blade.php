<div class="mx-auto max-w-4xl space-y-4">
    <header class="panel paper-grid page-heading flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1>Акаунт</h1>
            <p class="mt-2 text-sm text-muted">Дата реєстрації · {{ $user->created_at->isoFormat('D MMMM YYYY') }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="md:hidden">
            @csrf
            <button type="submit" class="action action-secondary"><x-icon name="logout" /> Вийти</button>
        </form>
    </header>

    <section class="panel grid gap-4 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <div>
            <h2>Профіль</h2>
            <p class="mt-1 text-sm text-muted">Твоє ім’я та пошта для входу.</p>
        </div>

        <form wire:submit="updateProfile" class="space-y-4">
            <x-input label="Ім’я та прізвище" name="name" autocomplete="name" required />
            <x-input label="Електронна пошта" name="email" type="email" autocomplete="email" required />

            <div class="flex flex-wrap items-center gap-3">
                <x-button target="updateProfile">Зберегти</x-button>
                @if ($profileStatus)
                    <p class="text-sm text-done" role="status">{{ $profileStatus }}</p>
                @endif
            </div>
        </form>
    </section>

    <section class="panel grid gap-4 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
        <div>
            <h2>Пароль</h2>
            <p class="mt-1 text-sm text-muted">Використовуй довгий пароль, якого немає в інших акаунтах.</p>
        </div>

        <form wire:submit="updatePassword" class="space-y-4">
            <x-input label="Поточний пароль" name="current_password" type="password" autocomplete="current-password" required />
            <x-input label="Новий пароль" name="password" type="password" autocomplete="new-password" required />
            <x-input label="Підтвердження нового пароля" name="password_confirmation" type="password" autocomplete="new-password" required />

            <div class="flex flex-wrap items-center gap-3">
                <x-button target="updatePassword">Змінити пароль</x-button>
                @if ($passwordStatus)
                    <p class="text-sm text-done" role="status">{{ $passwordStatus }}</p>
                @endif
            </div>
        </form>
    </section>
</div>
