<aside class="workspace-sidebar">
    <div class="mb-5 px-2">
        @include('partials.student.brand')
    </div>

    @isset($plan)
        @include('partials.student.plan-navigation')

        <nav aria-label="Навігація">
            <x-nav-link :href="route('dashboard')" icon="back">Усі предмети</x-nav-link>
        </nav>
    @else
        <nav class="grid gap-1" aria-label="Навігація">
            <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')" icon="book">Предмети</x-nav-link>
            <x-nav-link :href="route('lessons')" :active="request()->routeIs('lessons', 'lessons.*')" icon="plan">Уроки</x-nav-link>
        </nav>
    @endisset

    <div class="mt-auto pt-6">
        <div class="border-t border-line pt-3">
            @isset($plan)
                <div class="my-plan-account">
                    <a href="{{ route('account') }}" aria-label="Акаунт" class="my-plan-profile" wire:navigate>
                        <span class="my-plan-avatar" aria-hidden="true">{{ Str::substr(auth()->user()->name, 0, 1) }}</span>
                        <span class="min-w-0">
                            <span class="block truncate font-bold">{{ auth()->user()->name }}</span>
                            <span class="my-plan-profile-detail">{{ isset($activity) ? $activity->streakLabel() : 'Акаунт' }}</span>
                        </span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="my-plan-logout" aria-label="Вийти" title="Вийти"><x-icon name="logout" /></button>
                    </form>
                </div>
            @else
                <x-nav-link :href="route('account')" :active="request()->routeIs('account')" icon="person">
                    <span class="min-w-0">
                        <span class="block truncate text-text" x-data x-on:profile-updated.window="$el.textContent = $event.detail.name">{{ auth()->user()->name }}</span>
                        <span class="block text-xs font-medium">Акаунт</span>
                    </span>
                </x-nav-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="nav-item w-full">
                        <x-icon name="logout" />
                        Вийти
                    </button>
                </form>
            @endisset
        </div>
    </div>
</aside>
