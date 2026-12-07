<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.head')
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6">
            <div class="flex items-center gap-8">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2 font-semibold" wire:navigate>
                    <x-logo class="size-7" />
                    <span class="hidden sm:inline">{{ config('app.name') }}</span>
                </a>

                <nav class="flex items-center gap-1 text-sm font-medium">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">My learning</x-nav-link>
                    <x-nav-link :href="route('account')" :active="request()->routeIs('account')">Account</x-nav-link>
                </nav>
            </div>

            <div class="flex items-center gap-4 text-sm">
                <span class="hidden text-slate-500 md:inline" x-data x-on:profile-updated.window="$el.textContent = $event.detail.name">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="rounded-lg px-3 py-2 font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                        Log out
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
        {{ $slot }}
    </main>
</body>
</html>
