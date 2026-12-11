@use('App\Enums\MathAi\TaskType')

<div class="space-y-4">
    <nav aria-label="Навігація" class="text-sm">
        <a href="{{ route('lessons') }}" class="text-link inline-flex items-center gap-1" wire:navigate><x-icon name="back" class="size-4" /> Усі теми</a>
    </nav>

    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Тема {{ $topic->position }}</p>
        <h1 class="wrap-anywhere">{{ $topic->title }}</h1>
        @if ($topic->description)
            <p class="mt-2 max-w-2xl text-sm text-muted">{{ $topic->description }}</p>
        @endif
    </header>

    <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="panel overflow-hidden" aria-labelledby="subtopics-title">
            <h2 id="subtopics-title" class="border-b border-line px-4 py-4 sm:px-6">Підтеми</h2>
            <ol class="divide-y divide-line">
                @forelse ($topic->subtopics as $subtopic)
                    @php($viewed = $progress->hasViewed($subtopic->id))
                    <li>
                        <a href="{{ route('lessons.subtopic', [$topic, $subtopic]) }}" class="flex items-start gap-3 px-4 py-4 transition-colors hover:bg-paper sm:px-6" wire:navigate>
                            <span class="mathai-step" data-state="{{ $viewed ? 'viewed' : 'new' }}">
                                @if ($viewed)
                                    <x-icon name="check" class="size-4" /><span class="sr-only">Переглянуто</span>
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold wrap-anywhere">{{ $subtopic->title }}</span>
                                @if ($subtopic->summary)
                                    <span class="mt-0.5 block text-sm text-muted">{{ $subtopic->summary }}</span>
                                @endif
                            </span>
                            <x-icon name="arrow" class="mt-1 size-4 text-ink" />
                        </a>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center text-sm text-muted sm:px-6">Підтем поки немає.</li>
                @endforelse
            </ol>
        </section>

        <aside class="grid gap-4">
            <section class="panel grid gap-3 p-4 sm:p-5" aria-labelledby="test-title">
                <div class="flex items-center gap-3">
                    <span class="icon-tile"><x-icon name="test" /></span>
                    <h2 id="test-title">Тест за темою</h2>
                </div>

                @if ($topic->tasks->isEmpty())
                    <p class="text-sm text-muted">Завдань для тесту поки немає.</p>
                @else
                    <p class="text-sm text-muted">
                        {{ trans_choice('mathai.tasks', $topic->tasks->count(), ['count' => $topic->tasks->count()]) }} у форматі НМТ · {{ trans_choice('mathai.points', $topic->maxScore(), ['count' => $topic->maxScore()]) }}.
                        Після неправильної відповіді з’явиться підказка й можна спробувати ще раз.
                    </p>
                    <ul class="flex flex-wrap gap-1.5">
                        @foreach (TaskType::cases() as $type)
                            @if ($taskTypes[$type->value] ?? 0)
                                <li class="tag">{{ $type->label() }} · {{ $taskTypes[$type->value] }}</li>
                            @endif
                        @endforeach
                    </ul>

                    @include('livewire.student.mathai.partials.topic-progress', ['item' => $summary])

                    <a href="{{ route('lessons.test', $topic) }}" class="action action-primary" wire:navigate>
                        {{ $summary['in_progress'] ? 'Продовжити тест' : ($summary['attempts'] ? 'Пройти тест ще раз' : 'Почати тест') }}
                    </a>
                @endif
            </section>
        </aside>
    </div>
</div>
