<div class="space-y-4">
    <nav aria-label="Навігація" class="text-sm">
        <a href="{{ route('admin.lessons') }}" class="text-link inline-flex items-center gap-1" wire:navigate><x-icon name="back" class="size-4" /> Усі теми</a>
    </nav>

    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Тема</p>
        <h1 class="wrap-anywhere">{{ $topic->title }}</h1>
    </header>

    @include('livewire.admin.mathai.partials.status')

    <section class="panel p-4 sm:p-6" aria-labelledby="topic-form-title">
        <h2 id="topic-form-title" class="mb-4">Основне</h2>
        <form wire:submit="save" class="grid gap-4 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_7rem]">
            <x-input label="Назва" name="title" required maxlength="160" />
            <div>
                <x-input label="Адреса (латиницею)" name="slug" required maxlength="120" />
            </div>
            <x-input label="Порядок" name="position" type="number" min="1" max="999" required />
            <div class="md:col-span-3">
                <label for="description" class="text-sm font-semibold">Опис</label>
                <textarea id="description" wire:model="description" rows="3" maxlength="1000" class="field mt-1.5 resize-y"></textarea>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'description'])
            </div>
            <div class="md:col-span-3">
                <x-button target="save">Зберегти тему</x-button>
            </div>
        </form>
    </section>

    <section class="panel overflow-hidden" aria-labelledby="subtopics-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-6">
            <h2 id="subtopics-title">Підтеми · {{ $topic->subtopics->count() }}</h2>
            <a href="{{ route('admin.lessons.subtopics.create', $topic) }}" class="action action-secondary" wire:navigate>Додати підтему</a>
        </div>
        <ol class="divide-y divide-line">
            @forelse ($topic->subtopics as $subtopic)
                <li class="flex flex-wrap items-center gap-3 px-4 py-3 sm:px-6" wire:key="subtopic-{{ $subtopic->id }}">
                    <span class="w-6 text-sm tabular-nums text-muted">{{ $subtopic->position }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold wrap-anywhere">{{ $subtopic->title }}</p>
                        <p class="mt-0.5 flex flex-wrap gap-1.5 text-xs text-muted">
                            <span @class(['tag', 'tag-ink' => filled($subtopic->cheat_sheet)])>{{ filled($subtopic->cheat_sheet) ? 'Шпаргалка' : 'Без шпаргалки' }}</span>
                            <span @class(['tag', 'tag-ink' => filled($subtopic->lesson_url)])>{{ filled($subtopic->lesson_url) ? 'Є онлайн-урок' : 'Без онлайн-уроку' }}</span>
                            @if ($subtopic->interactiveLabel())
                                <span class="tag">{{ $subtopic->interactiveLabel() }}</span>
                            @endif
                            <span class="tag">Завдань: {{ $subtopic->tasks_count }}</span>
                        </p>
                    </div>
                    <a href="{{ route('admin.lessons.subtopics.edit', [$topic, $subtopic]) }}" class="text-link text-sm" wire:navigate>Редагувати</a>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-muted sm:px-6">Підтем поки немає.</li>
            @endforelse
        </ol>
    </section>

    <section class="panel overflow-hidden" aria-labelledby="tasks-title">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line px-4 py-3 sm:px-6">
            <div>
                <h2 id="tasks-title">Тест за темою · {{ trans_choice('mathai.tasks', $topic->tasks->count(), ['count' => $topic->tasks->count()]) }}</h2>
                <p class="mt-0.5 text-sm text-muted">Максимум — {{ trans_choice('mathai.points', $topic->maxScore(), ['count' => $topic->maxScore()]) }}. Зміни діють для нових спроб.</p>
            </div>
            <a href="{{ route('admin.lessons.tasks.create', $topic) }}" class="action action-secondary" wire:navigate>Додати завдання</a>
        </div>
        <ol class="divide-y divide-line">
            @forelse ($topic->tasks as $task)
                <li class="flex flex-wrap items-start gap-3 px-4 py-3 sm:px-6" wire:key="task-{{ $task->id }}">
                    <span class="w-6 pt-0.5 text-sm tabular-nums text-muted">{{ $task->position }}</span>
                    <div class="min-w-0 flex-1">
                        <div class="theory-content text-sm" data-mathai-math>{{ $task->promptHtml() }}</div>
                        <p class="mt-1.5 flex flex-wrap gap-1.5">
                            <span class="tag tag-ink">{{ $task->type->label() }}</span>
                            <span class="tag">Відповідь: {{ $task->correctAnswerText() }}</span>
                            @if ($task->subtopic)
                                <span class="tag">{{ $task->subtopic->title }}</span>
                            @endif
                            @unless (filled($task->hint))
                                <span class="tag bg-error/10 text-error">Без підказки</span>
                            @endunless
                        </p>
                    </div>
                    <a href="{{ route('admin.lessons.tasks.edit', [$topic, $task]) }}" class="text-link text-sm" wire:navigate>Редагувати</a>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-sm text-muted sm:px-6">Завдань поки немає.</li>
            @endforelse
        </ol>
    </section>
</div>
