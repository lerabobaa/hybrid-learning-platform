<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
</head>
<body>
    <header class="border-b border-line bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-x-4 gap-y-2 px-4 py-3 sm:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-2 font-heading text-xl font-bold">
                <x-logo />
                Зошит
            </a>

            <nav aria-label="Доступ до тренажера" class="flex flex-wrap items-center gap-2">
                @auth('web')
                    <a href="{{ route('dashboard') }}" class="action action-primary">Предмети</a>
                @else
                    <a href="{{ route('login') }}" class="action action-secondary">Увійти</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-10 sm:px-8 sm:py-20">
        <div class="panel paper-grid p-5 sm:p-10 lg:p-14">
            <div>
                <h1 class="text-4xl sm:text-5xl">Твій навчальний простір</h1>
                <p class="mt-4 max-w-md text-muted">Обери предмет і розпочни навчання у своєму темпі.</p>

                <div class="mt-6 flex flex-wrap gap-2">
                    @auth('web')
                        <a href="{{ route('dashboard') }}" class="action action-primary">Переглянути предмети <x-icon name="arrow" /></a>
                    @else
                        <a href="{{ route('register') }}" class="action action-primary">Створити акаунт <x-icon name="arrow" /></a>
                    @endauth
                </div>
            </div>

        </div>
    </main>
</body>
</html>
