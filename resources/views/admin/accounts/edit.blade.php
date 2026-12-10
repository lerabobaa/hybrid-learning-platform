@php($title = $ownAccount ? 'Налаштування' : 'Редагувати адміністратора')

@component('layouts.admin', ['title' => $title])
    <div class="space-y-4">
        <header class="panel paper-grid page-heading space-y-3">
            @unless ($ownAccount)
                <a href="{{ route('admin.accounts') }}" class="text-link inline-flex items-center gap-2 text-sm" wire:navigate>
                    <x-icon name="back" class="size-4" /> Адміністратори
                </a>
            @endunless
            <h1>{{ $title }}</h1>
        </header>

        <section class="panel grid gap-4 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <h2>Профіль</h2>

            <form method="POST" action="{{ $ownAccount ? route('admin.settings.update') : route('admin.accounts.update', $admin) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                @include('admin.accounts.profile-fields')

                <div class="flex flex-wrap items-center gap-3">
                    <x-button>Зберегти</x-button>
                    @if (session('profileStatus'))
                        <p class="text-sm text-done" role="status">{{ session('profileStatus') }}</p>
                    @endif
                </div>
            </form>
        </section>

        <section class="panel grid gap-4 p-4 sm:p-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,2fr)]">
            <h2>Пароль</h2>

            <form method="POST" action="{{ $ownAccount ? route('admin.settings.password.update') : route('admin.accounts.password.update', $admin) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                @if ($ownAccount)
                    <x-input label="Поточний пароль" name="current_password" type="password" autocomplete="current-password" :livewire="false" required />
                @endif
                @include('admin.accounts.password-fields', ['passwordLabel' => 'Новий пароль'])

                <div class="flex flex-wrap items-center gap-3">
                    <x-button>Змінити пароль</x-button>
                    @if (session('passwordStatus'))
                        <p class="text-sm text-done" role="status">{{ session('passwordStatus') }}</p>
                    @endif
                </div>
            </form>
        </section>
    </div>
@endcomponent
