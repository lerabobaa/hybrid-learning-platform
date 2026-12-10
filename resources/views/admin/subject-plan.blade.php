@component('layouts.admin', ['title' => 'План · '.$subject->title])
    <div class="space-y-4">
        <a class="text-link inline-flex items-center gap-2 text-sm" href="{{ route('admin.subjects') }}" wire:navigate>
            <x-icon name="back" class="size-4" /> Усі предмети
        </a>

        <header class="panel paper-grid page-heading flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="eyebrow mb-1">{{ $subject->title }}</p>
                <h1>Навчальний план</h1>
            </div>
            @if ($topics->isNotEmpty())
                <div class="flex flex-wrap gap-2">
                    <a class="action action-secondary" href="{{ route('admin.subjects.theory.create', $subject) }}" wire:navigate>Додати теорію</a>
                    <a class="action action-primary" href="{{ route('admin.subjects.practice.create', $subject) }}" wire:navigate>Додати практику</a>
                </div>
            @endif
        </header>

        @include('partials.plan-status')

        <div class="grid items-start gap-4 lg:grid-cols-[minmax(0,1fr)_17rem]">
            <div class="space-y-4">
                <section class="panel space-y-3 p-4 sm:p-5">
                    <h2>Нова тема</h2>
                    <form class="flex flex-wrap items-end gap-3" method="POST" action="{{ route('admin.subjects.topics.store', $subject) }}">
                        @csrf
                        <label class="min-w-44 flex-1 text-sm font-semibold">
                            Назва теми
                            <input class="field mt-1.5" name="title" maxlength="120" required>
                        </label>
                        <x-button>Додати тему</x-button>
                    </form>
                </section>

                @forelse ($topics as $topic)
                    @php($canReorder = $topic->items->count() > 1)
                    <section class="panel overflow-hidden" aria-label="{{ $topic->title }}">
                        <form class="flex flex-wrap items-end gap-3 border-b border-line px-4 py-4 sm:px-5" method="POST"
                            action="{{ route('admin.subjects.topics.update', [$subject, $topic]) }}">
                            @csrf
                            @method('PATCH')
                            <label class="min-w-36 flex-1 text-sm font-semibold">
                                Тема
                                <input class="field mt-1.5 font-normal" name="title" maxlength="120" value="{{ $topic->title }}" required>
                            </label>
                            <label class="w-20 text-sm font-semibold">
                                Позиція
                                <input class="field mt-1.5 font-normal" type="number" name="position" min="1" max="{{ $topics->count() }}" value="{{ $topic->position }}" required>
                            </label>
                            <x-button variant="secondary">Зберегти тему</x-button>
                        </form>
                        <ul class="divide-y divide-line" @if ($canReorder) data-plan-order="{{ route('admin.subjects.topics.items.reorder', [$subject, $topic]) }}" @endif>
                            @foreach ($topic->items as $item)
                                <li data-plan-order-item="{{ $item->id }}" @class([
                                    'flex flex-wrap items-center gap-2 px-4 py-3 sm:gap-3 sm:px-5',
                                    'bg-paper text-muted grayscale' => ! $item->is_visible,
                                ])>
                                    @if ($canReorder)
                                        <span data-plan-drag draggable="true" title="Перетягніть для зміни порядку"
                                            class="grid size-8 shrink-0 cursor-grab place-items-center text-muted active:cursor-grabbing" aria-hidden="true">
                                            <x-icon name="grip" />
                                        </span>
                                    @endif
                                    <span data-plan-position class="shrink-0 text-sm text-muted">{{ $item->position }}.</span>
                                    <div class="min-w-0 grow basis-36 sm:basis-0">
                                        <h3 class="wrap-anywhere">{{ $item->title }}</h3>
                                        <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-muted">
                                            <x-plan-item-type :type="$item->type" />
                                            <span>{{ $item->expected_minutes }} хв · {{ $item->is_visible ? 'Видимий' : 'Прихований' }}
                                                @if ($item->type === \App\Enums\PlanItemType::Test)
                                                    · Питань для учня: {{ $item->test_question_count }}
                                                    @if ($item->is_final_test) · Підсумковий @endif
                                                @elseif ($item->isPcOnlyPractice())
                                                    · Лише ПК · Необов’язкова
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                    <div class="ms-auto flex shrink-0 items-center gap-1.5">
                                        @if ($canReorder)
                                            <button type="button" data-plan-move="up" @disabled($loop->first) aria-label="Перемістити вище · {{ $item->title }}"
                                                title="Перемістити вище" class="grid size-9 cursor-pointer place-items-center rounded-lg text-muted enabled:hover:bg-ink-soft enabled:hover:text-ink disabled:opacity-35">
                                                <x-icon name="up" />
                                            </button>
                                            <button type="button" data-plan-move="down" @disabled($loop->last) aria-label="Перемістити нижче · {{ $item->title }}"
                                                title="Перемістити нижче" class="grid size-9 cursor-pointer place-items-center rounded-lg text-muted enabled:hover:bg-ink-soft enabled:hover:text-ink disabled:opacity-35">
                                                <x-icon name="down" />
                                            </button>
                                        @endif
                                        @if (in_array($item->type, [\App\Enums\PlanItemType::Theory, \App\Enums\PlanItemType::Practice, \App\Enums\PlanItemType::Test], true))
                                            <a class="text-link text-sm" href="{{ route('admin.subjects.'.$item->type->value.'.edit', [$subject, $item]) }}" wire:navigate>Редагувати</a>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                        @if ($canReorder)
                            <p data-plan-order-status role="status" class="border-t border-line px-4 py-2 text-sm text-muted empty:sr-only data-error:text-error sm:px-5"></p>
                        @endif
                        <div class="flex flex-wrap gap-x-4 gap-y-2 border-t border-line px-4 py-3 sm:px-5">
                            <a class="text-link text-sm" href="{{ route('admin.subjects.theory.create', ['subject' => $subject, 'topic' => $topic->id]) }}" wire:navigate>Додати теорію</a>
                            <a class="text-link text-sm" href="{{ route('admin.subjects.practice.create', ['subject' => $subject, 'topic' => $topic->id]) }}" wire:navigate>Додати практику</a>
                            @if ($testsAvailable)
                                <a class="text-link text-sm" href="{{ route('admin.subjects.test.create', ['subject' => $subject, 'topic' => $topic->id]) }}" wire:navigate>Додати тест</a>
                            @endif
                        </div>
                    </section>
                @empty
                    <p class="text-sm text-muted">Додайте тему, щоб розмістити в ній матеріали.</p>
                @endforelse
            </div>

            <section class="panel overflow-hidden">
                <h2 class="border-b border-line px-4 py-4 text-lg">Плани учнів</h2>
                <ul class="divide-y divide-line">
                    @forelse ($enrollments as $enrollment)
                        <li>
                            <a class="block px-4 py-3 hover:bg-paper" href="{{ route('admin.subjects.enrollments.show', [$subject, $enrollment]) }}" wire:navigate>
                                <span class="block text-sm font-semibold wrap-anywhere text-ink">{{ $enrollment->user->name }}</span>
                                <span class="block text-xs wrap-anywhere text-muted">{{ $enrollment->user->email }}</span>
                            </a>
                        </li>
                    @empty
                        <li class="px-4 py-4 text-sm text-muted">Учнів ще немає.</li>
                    @endforelse
                </ul>
                @if ($enrollments->hasPages())
                    <nav class="flex justify-between gap-2 border-t border-line p-3 text-sm" aria-label="Сторінки списку учнів">
                        @if ($enrollments->previousPageUrl())
                            <a class="text-link" href="{{ $enrollments->previousPageUrl() }}" wire:navigate>Назад</a>
                        @endif
                        @if ($enrollments->nextPageUrl())
                            <a class="text-link ms-auto" href="{{ $enrollments->nextPageUrl() }}" wire:navigate>Далі</a>
                        @endif
                    </nav>
                @endif
            </section>
        </div>
    </div>
@endcomponent
