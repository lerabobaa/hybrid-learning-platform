<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.head')
</head>
<body class="min-h-full bg-slate-100 font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col md:flex-row">
        <aside class="flex shrink-0 flex-col bg-slate-900 text-slate-300 md:w-64">
            <div class="flex h-16 items-center gap-2 px-6 font-semibold text-white">
                <x-logo class="size-7" />
                <span>{{ config('app.name') }}</span>
                <span class="ml-auto rounded bg-indigo-500/20 px-1.5 py-0.5 text-xs font-medium text-indigo-300">Admin</span>
            </div>

            <nav class="flex gap-1 overflow-x-auto px-3 pb-3 text-sm font-medium md:flex-1 md:flex-col md:pb-0">
                <x-admin.nav-link :href="route('admin.dashboard')" :active="request()->routeIs('admin.dashboard')">Dashboard</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.students')" :active="request()->routeIs('admin.students')">Students</x-admin.nav-link>
                <x-admin.nav-link :href="route('admin.settings')" :active="request()->routeIs('admin.settings')">Settings</x-admin.nav-link>
            </nav>

            <div class="border-t border-slate-800 p-4 text-sm">
                <p class="truncate font-medium text-white">{{ auth('admin')->user()->name }}</p>
                <p class="truncate text-slate-400">{{ auth('admin')->user()->email }}</p>
                <form method="POST" action="{{ route('admin.logout') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="text-slate-400 hover:text-white">Sign out</button>
                </form>
            </div>
        </aside>

        <main class="flex-1 px-4 py-8 sm:px-8">
            <div class="mx-auto max-w-6xl">
                {{ $slot }}
            </div>
        </main>
    </div>
</body>
</html>
