<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body>
    <div class="workspace" @isset($plan) data-student-plan @endisset>
        @include('partials.student.sidebar')

        <header class="workspace-mobile-header">
            @include('partials.student.brand')
            <x-nav-link :href="route('account')" :active="request()->routeIs('account')" icon="person" class="px-2">
                Акаунт
            </x-nav-link>
        </header>

        @isset($plan)
            <details class="border-b border-line bg-white px-4 py-2 md:hidden">
                <summary class="cursor-pointer py-2 text-sm font-semibold text-ink">Теми та прогрес</summary>
                <div class="pb-2 pt-1">
                    @include('partials.student.plan-navigation', ['mobile' => true])
                </div>
            </details>

            @include('partials.student.plan-reset-dialog')
        @endisset

        <main class="workspace-content">
            {{ $slot }}
        </main>
    </div>

    @livewireScripts
</body>
</html>
