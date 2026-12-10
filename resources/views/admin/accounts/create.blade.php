@component('layouts.admin', ['title' => 'Додати адміністратора'])
    <div class="space-y-4">
        <header class="panel paper-grid page-heading space-y-3">
            <a href="{{ route('admin.accounts') }}" class="text-link inline-flex items-center gap-2 text-sm" wire:navigate>
                <x-icon name="back" class="size-4" /> Адміністратори
            </a>
            <h1>Додати адміністратора</h1>
        </header>

        <form method="POST" action="{{ route('admin.accounts.store') }}" class="panel max-w-2xl space-y-4 p-4 sm:p-6">
            @csrf
            @include('admin.accounts.profile-fields')
            @include('admin.accounts.password-fields', ['passwordLabel' => 'Пароль'])

            <x-button>Створити адміністратора</x-button>
        </form>
    </div>
@endcomponent
