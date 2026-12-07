<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    @include('partials.head')
</head>
<body class="min-h-full bg-slate-50 font-sans text-slate-900 antialiased">
    <div class="flex min-h-screen flex-col">
        <header class="mx-auto flex w-full max-w-6xl items-center justify-between px-4 py-6 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-semibold">
                <x-logo class="size-8" />
                {{ config('app.name') }}
            </a>

            <nav class="flex items-center gap-2 text-sm font-medium">
                @auth('web')
                    <a href="{{ route('dashboard') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-500">My learning</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg px-4 py-2 text-slate-600 hover:bg-slate-100 hover:text-slate-900">Log in</a>
                    <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white hover:bg-indigo-500">Sign up</a>
                @endauth
            </nav>
        </header>

        <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col justify-center px-4 pb-24 sm:px-6">
            <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Hybrid learning</p>
            <h1 class="mt-3 max-w-2xl text-4xl font-semibold tracking-tight sm:text-5xl">
                Learn in class and online, in one place.
            </h1>
            <p class="mt-5 max-w-xl text-lg text-slate-600">
                Create your student account to get access to your lessons and course materials.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="rounded-lg bg-indigo-600 px-5 py-3 text-sm font-semibold text-white shadow-xs hover:bg-indigo-500">Create an account</a>
                <a href="{{ route('login') }}" class="rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">I already have one</a>
            </div>
        </main>
    </div>
</body>
</html>
