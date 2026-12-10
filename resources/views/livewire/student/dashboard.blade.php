<div class="space-y-4">
    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1 wrap-anywhere">Привіт, {{ auth()->user()->name }}</p>
        <h1>Предмети</h1>
    </header>

    @if ($subjects->isEmpty())
        <section class="panel grid justify-items-center gap-3 px-4 py-12 text-center">
            <span class="icon-tile"><x-icon name="book" /></span>
            <h2>Доступних предметів поки немає</h2>
        </section>
    @else
        <ul class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Доступні предмети">
            @foreach ($subjects as $subject)
                <li>
                    <a href="{{ route('subjects.show', $subject) }}" class="panel group flex h-full items-center gap-3 p-4 transition-colors hover:border-ink hover:bg-ink-soft/35 sm:p-5" wire:navigate>
                        <x-subject-icon :subject="$subject" class="size-12" />
                        <h2 class="min-w-0 flex-1 text-lg wrap-anywhere group-hover:text-ink">{{ $subject->title }}</h2>
                        <x-icon name="arrow" class="text-ink" />
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
