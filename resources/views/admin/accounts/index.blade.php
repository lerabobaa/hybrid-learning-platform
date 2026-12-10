@component('layouts.admin', ['title' => 'Адміністратори'])
    <div class="space-y-4">
        <header class="panel paper-grid page-heading flex flex-wrap items-center justify-between gap-4">
            <h1>Адміністратори</h1>
            <a href="{{ route('admin.accounts.create') }}" class="action action-primary" wire:navigate>Додати адміністратора</a>
        </header>

        @if (session('status'))
            <p class="panel bg-done-soft p-3 text-sm font-semibold text-done" role="status">{{ session('status') }}</p>
        @endif

        <ul class="panel divide-y divide-line" aria-label="Облікові записи адміністраторів">
            @foreach ($admins as $admin)
                @php($ownAccount = $admin->is(auth('admin')->user()))
                <li class="flex items-center justify-between gap-3 px-4 py-3 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <p class="font-semibold wrap-anywhere">{{ $admin->name }}</p>
                            @if ($ownAccount)
                                <span class="tag tag-ink">Ви</span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-sm wrap-anywhere text-muted">{{ $admin->email }}</p>
                    </div>
                    <a href="{{ $ownAccount ? route('admin.settings') : route('admin.accounts.edit', $admin) }}"
                        class="action action-secondary shrink-0" aria-label="Редагувати обліковий запис {{ $admin->email }}" wire:navigate>Редагувати</a>
                </li>
            @endforeach
        </ul>
    </div>
@endcomponent
