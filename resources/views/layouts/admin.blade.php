<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body>
    <div class="min-h-dvh md:grid md:grid-cols-[13.5rem_minmax(0,1fr)]">
        <aside class="flex flex-col gap-3 border-b border-line bg-white px-4 py-3 md:sticky md:top-0 md:h-dvh md:overflow-y-auto md:border-r md:border-b-0 md:py-5">
            <div class="flex items-center gap-2.5">
                <x-logo />
                <div>
                    <div class="font-heading font-bold">Зошит</div>
                    <p class="text-xs text-muted">Адміністрування</p>
                </div>
            </div>

            <nav class="flex flex-wrap gap-1 md:mt-2 md:flex-col" aria-label="Адміністрування">
                <x-nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')" icon="chart">Огляд</x-nav-link>
                <x-nav-link :href="route('admin.students')" :active="request()->routeIs('admin.students')" icon="person">Учні</x-nav-link>
                <x-nav-link :href="route('admin.subjects')" :active="request()->routeIs('admin.subjects', 'admin.subjects.*')" icon="book">Предмети</x-nav-link>
                <x-nav-link :href="route('admin.lessons')" :active="request()->routeIs('admin.lessons', 'admin.lessons.*')" icon="plan">Уроки</x-nav-link>
                <x-nav-link :href="route('admin.results')" :active="request()->routeIs('admin.results', 'admin.results.*')" icon="test">Результати тестів</x-nav-link>
                <x-nav-link :href="route('admin.accounts')" :active="request()->routeIs('admin.accounts', 'admin.accounts.*')" icon="person">Адміністратори</x-nav-link>
                <x-nav-link :href="route('admin.settings')" :active="request()->routeIs('admin.settings')" icon="settings">Налаштування</x-nav-link>
            </nav>

            <div class="flex min-w-0 items-center justify-between gap-3 border-t border-line pt-3 md:mt-auto md:block">
                <div class="min-w-0">
                    <p class="truncate text-sm font-semibold">{{ auth('admin')->user()->name }}</p>
                    <p class="truncate text-xs text-muted">{{ auth('admin')->user()->email }}</p>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}" class="md:mt-2">
                    @csrf
                    <button type="submit" class="nav-item w-full"><x-icon name="logout" /> Вийти</button>
                </form>
            </div>
        </aside>

        <main class="mx-auto w-full min-w-0 max-w-6xl px-4 py-5 sm:px-6 sm:py-7 lg:px-8">
            {{ $slot }}
        </main>
    </div>
    @livewireScripts
</body>
</html>
