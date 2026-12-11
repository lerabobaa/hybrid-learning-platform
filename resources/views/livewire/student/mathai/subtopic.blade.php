<div class="space-y-4">
    <nav aria-label="Навігація" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
        <a href="{{ route('lessons') }}" class="text-link" wire:navigate>Уроки</a>
        <span class="text-muted" aria-hidden="true">/</span>
        <a href="{{ route('lessons.topic', $topic) }}" class="text-link" wire:navigate>{{ $topic->title }}</a>
    </nav>

    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Підтема {{ $number }} з {{ $total }}</p>
        <h1 class="wrap-anywhere">{{ $subtopic->title }}</h1>
        @if ($subtopic->summary)
            <p class="mt-2 max-w-2xl text-sm text-muted">{{ $subtopic->summary }}</p>
        @endif
    </header>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
        <section class="panel p-4 sm:p-6" aria-labelledby="cheat-sheet-title">
            <h2 id="cheat-sheet-title" class="mb-4 flex items-center gap-2"><x-icon name="book" class="text-ink" /> Шпаргалка</h2>
            @if (filled($subtopic->cheat_sheet))
                <div class="theory-content mathai-cheat-sheet" data-mathai-math wire:ignore>{{ $subtopic->cheatSheetHtml() }}</div>
            @else
                <p class="text-sm text-muted">Шпаргалку до цієї підтеми ще готують.</p>
            @endif
        </section>

        <aside class="grid gap-4">
            <section class="panel grid gap-3 p-4 sm:p-5" aria-labelledby="lesson-title">
                <h2 id="lesson-title" class="flex items-center gap-2"><x-icon name="practice" class="text-ink" /> Онлайн-урок</h2>
                @if ($subtopic->lesson_url)
                    <p class="text-sm text-muted">Відеоурок або заняття з учителем за цією підтемою.</p>
                    <a href="{{ $subtopic->lesson_url }}" class="action action-primary" target="_blank" rel="noopener noreferrer">
                        Перейти до уроку <x-icon name="arrow" class="size-4" />
                    </a>
                @else
                    <p class="text-sm text-muted">Посилання на онлайн-урок з’явиться згодом.</p>
                @endif
            </section>

            <section class="mathai-placeholder" aria-labelledby="interactive-title">
                <span class="icon-tile"><x-icon name="star" /></span>
                <h2 id="interactive-title" class="text-base">Інтерактив</h2>
                <p class="text-sm text-muted">
                    {{ $subtopic->interactiveLabel() ? $subtopic->interactiveLabel().' з’явиться тут згодом.' : 'Тут з’явиться інтерактивне завдання.' }}
                </p>
            </section>
        </aside>
    </div>

    <nav class="flex flex-wrap justify-between gap-3" aria-label="Підтеми">
        @if ($previous)
            <a href="{{ route('lessons.subtopic', [$topic, $previous]) }}" class="action action-secondary" wire:navigate>
                <x-icon name="back" class="size-4" /> <span class="wrap-anywhere">{{ $previous->title }}</span>
            </a>
        @else
            <span></span>
        @endif

        @if ($next)
            <a href="{{ route('lessons.subtopic', [$topic, $next]) }}" class="action action-primary" wire:navigate>
                <span class="wrap-anywhere">{{ $next->title }}</span> <x-icon name="arrow" class="size-4" />
            </a>
        @else
            <a href="{{ route('lessons.test', $topic) }}" class="action action-primary" wire:navigate>
                До тесту за темою <x-icon name="arrow" class="size-4" />
            </a>
        @endif
    </nav>
</div>
