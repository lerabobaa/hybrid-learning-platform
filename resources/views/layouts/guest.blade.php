<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
</head>
<body>
    <main class="paper-grid flex min-h-dvh flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('home') }}" class="mb-6 flex items-center gap-2.5 font-heading text-xl font-bold" wire:navigate>
            <x-logo />
            Зошит
        </a>

        <div class="panel w-full max-w-md p-5 sm:p-8">
            {{ $slot }}
        </div>
    </main>
</body>
</html>
