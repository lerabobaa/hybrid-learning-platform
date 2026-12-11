<div class="space-y-4">
    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Математика · підготовка до НМТ</p>
        <h1>Уроки</h1>
        <p class="mt-2 max-w-2xl text-sm text-muted">Опрацюй конспекти підтем, а наприкінці кожної теми перевір себе тестом у форматі НМТ.</p>
    </header>

    @if ($progress->isEmpty())
        <section class="panel grid justify-items-center gap-3 px-4 py-12 text-center">
            <span class="icon-tile"><x-icon name="book" /></span>
            <h2>Уроків поки немає</h2>
        </section>
    @else
        <ol class="grid gap-3 lg:grid-cols-3" aria-label="Теми">
            @foreach ($progress as $item)
                @php($topic = $item['topic'])
                <li>
                    <a href="{{ route('lessons.topic', $topic) }}" class="panel group flex h-full flex-col gap-4 p-4 transition-colors hover:border-ink sm:p-5" wire:navigate>
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="eyebrow">Тема {{ $loop->iteration }}</p>
                                <h2 class="mt-1 wrap-anywhere group-hover:text-ink">{{ $topic->title }}</h2>
                            </div>
                            <x-icon name="arrow" class="mt-1 text-ink" />
                        </div>

                        @if ($topic->description)
                            <p class="text-sm text-muted">{{ $topic->description }}</p>
                        @endif

                        <div class="mt-auto grid gap-3 border-t border-line pt-4">
                            @include('livewire.student.mathai.partials.topic-progress', ['item' => $item])
                        </div>
                    </a>
                </li>
            @endforeach
        </ol>
    @endif
</div>
