@use('App\Enums\MathAi\TaskType')
@use('App\Support\MathAi\MathMarkdown')

@php($letters = TaskType::LETTERS)

<div class="space-y-4">
    <nav aria-label="Навігація" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
        <a href="{{ route('admin.lessons') }}" class="text-link" wire:navigate>Уроки</a>
        <span class="text-muted" aria-hidden="true">/</span>
        <a href="{{ route('admin.lessons.topic', $topic) }}" class="text-link" wire:navigate>{{ $topic->title }}</a>
    </nav>

    <header class="panel paper-grid page-heading">
        <p class="eyebrow mb-1">Тест · {{ $topic->title }}</p>
        <h1>{{ $task ? 'Завдання '.$task->position : 'Нове завдання' }}</h1>
    </header>

    @include('livewire.admin.mathai.partials.status')

    <form wire:submit="save" class="grid items-start gap-4 xl:grid-cols-2">
        <section class="panel grid gap-4 p-4 sm:p-6">
            <div class="grid gap-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_7rem]">
                <div>
                    <label for="type" class="text-sm font-semibold">Формат</label>
                    <select id="type" wire:model.live="type" class="field mt-1.5">
                        @foreach (TaskType::cases() as $case)
                            <option value="{{ $case->value }}">{{ $case->label() }} ({{ $case->shortLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="subtopic_id" class="text-sm font-semibold">Підтема</label>
                    <select id="subtopic_id" wire:model="subtopic_id" class="field mt-1.5">
                        <option value="">Без підтеми</option>
                        @foreach ($subtopics as $subtopic)
                            <option value="{{ $subtopic->id }}">{{ $subtopic->title }}</option>
                        @endforeach
                    </select>
                    @include('livewire.admin.mathai.partials.field-error', ['name' => 'subtopic_id'])
                </div>
                <x-input label="Порядок" name="position" type="number" min="1" max="999" required />
            </div>

            <div>
                <label for="prompt" class="text-sm font-semibold">Умова</label>
                <textarea id="prompt" wire:model.live.debounce.600ms="prompt" rows="4" class="field mt-1.5 resize-y font-mono text-sm"
                    @error('prompt') aria-invalid="true" @enderror></textarea>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'prompt'])
                <div class="mt-1.5">@include('livewire.admin.mathai.partials.markdown-help')</div>
            </div>

            @if ($taskType === TaskType::SingleChoice)
                <fieldset class="grid gap-2">
                    <legend class="text-sm font-semibold">Варіанти відповіді · позначте правильний</legend>
                    @include('livewire.admin.mathai.partials.field-error', ['name' => 'correct'])
                    @foreach ($letters as $index => $letter)
                        <div wire:key="option-{{ $index }}">
                            <div class="flex items-center gap-2">
                                <label class="flex shrink-0 items-center gap-1.5 text-sm font-bold">
                                    <input type="radio" wire:model.live="correct" value="{{ $index }}" class="size-4 accent-[var(--color-ink)]"
                                        aria-label="Правильна відповідь {{ $letter }}">
                                    {{ $letter }}
                                </label>
                                <input type="text" wire:model.live.debounce.600ms="options.{{ $index }}" class="field" aria-label="Варіант {{ $letter }}"
                                    @error('options.'.$index) aria-invalid="true" @enderror>
                            </div>
                            @include('livewire.admin.mathai.partials.field-error', ['name' => 'options.'.$index])
                        </div>
                    @endforeach
                </fieldset>
            @elseif ($taskType === TaskType::Matching)
                <fieldset class="grid gap-2">
                    <legend class="text-sm font-semibold">Рядки 1–3 та правильні відповіді</legend>
                    @foreach (range(0, TaskType::MATCHING_ROWS - 1) as $row)
                        <div wire:key="left-{{ $row }}">
                            <div class="flex items-center gap-2">
                                <span class="w-4 text-sm font-bold">{{ $row + 1 }}</span>
                                <input type="text" wire:model.live.debounce.600ms="left.{{ $row }}" class="field" aria-label="Рядок {{ $row + 1 }}"
                                    @error('left.'.$row) aria-invalid="true" @enderror>
                                <select wire:model.live="pairs.{{ $row }}" class="field w-24 shrink-0" aria-label="Правильна відповідь для рядка {{ $row + 1 }}"
                                    @error('pairs.'.$row) aria-invalid="true" @enderror>
                                    <option value="">—</option>
                                    @foreach ($letters as $index => $letter)
                                        <option value="{{ $index }}">{{ $letter }}</option>
                                    @endforeach
                                </select>
                            </div>
                            @include('livewire.admin.mathai.partials.field-error', ['name' => 'left.'.$row])
                            @include('livewire.admin.mathai.partials.field-error', ['name' => 'pairs.'.$row])
                        </div>
                    @endforeach
                </fieldset>
                <fieldset class="grid gap-2">
                    <legend class="text-sm font-semibold">Варіанти А–Д</legend>
                    @foreach ($letters as $index => $letter)
                        <div wire:key="right-{{ $index }}">
                            <div class="flex items-center gap-2">
                                <span class="w-4 text-sm font-bold">{{ $letter }}</span>
                                <input type="text" wire:model.live.debounce.600ms="right.{{ $index }}" class="field" aria-label="Варіант {{ $letter }}"
                                    @error('right.'.$index) aria-invalid="true" @enderror>
                            </div>
                            @include('livewire.admin.mathai.partials.field-error', ['name' => 'right.'.$index])
                        </div>
                    @endforeach
                </fieldset>
            @else
                <div class="max-w-xs">
                    <x-input label="Правильна відповідь (число)" name="short_answer" placeholder="Наприклад, 2,5" required />
                </div>
            @endif

            <div>
                <label for="hint" class="text-sm font-semibold">Підказка після неправильної відповіді</label>
                <textarea id="hint" wire:model.live.debounce.600ms="hint" rows="3" class="field mt-1.5 resize-y font-mono text-sm"></textarea>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'hint'])
            </div>

            <div>
                <label for="explanation" class="text-sm font-semibold">Розв’язання (показується після останньої спроби)</label>
                <textarea id="explanation" wire:model.live.debounce.600ms="explanation" rows="3" class="field mt-1.5 resize-y font-mono text-sm"></textarea>
                @include('livewire.admin.mathai.partials.field-error', ['name' => 'explanation'])
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-4">
                <x-button target="save">Зберегти завдання</x-button>
                @if ($task)
                    <button type="button" wire:click="delete" class="action text-error hover:bg-error/5"
                        wire:confirm="Видалити завдання? Відповіді учнів на нього буде видалено, набрані бали в завершених спробах збережуться.">
                        Видалити
                    </button>
                @endif
            </div>
        </section>

        <section class="panel grid gap-4 p-4 sm:p-6 xl:sticky xl:top-4" aria-labelledby="preview-title" data-mathai-math>
            <h2 id="preview-title">Як побачить учень</h2>
            <div class="flex flex-wrap gap-2">
                <span class="tag tag-ink">{{ $taskType->label() }}</span>
                <span class="tag">{{ trans_choice('mathai.points', $taskType->maxPoints(), ['count' => $taskType->maxPoints()]) }}</span>
            </div>
            <div class="theory-content">{{ MathMarkdown::render($prompt) }}</div>

            @if ($taskType === TaskType::SingleChoice)
                <ul class="grid gap-2">
                    @foreach ($letters as $index => $letter)
                        <li @class(['mathai-option', 'border-done bg-done-soft' => (string) $correct === (string) $index])>
                            <span class="mathai-letter">{{ $letter }}</span>
                            <span class="min-w-0 wrap-anywhere">{{ $options[$index] ?? '' }}</span>
                        </li>
                    @endforeach
                </ul>
            @elseif ($taskType === TaskType::Matching)
                <div class="grid gap-3 sm:grid-cols-2">
                    <ol class="grid content-start gap-2">
                        @foreach ($left as $row => $item)
                            <li class="flex gap-2 rounded-xl border border-line p-2.5"><span class="mathai-letter">{{ $row + 1 }}</span><span class="min-w-0 wrap-anywhere">{{ $item }}</span></li>
                        @endforeach
                    </ol>
                    <ol class="grid content-start gap-2">
                        @foreach ($right as $index => $item)
                            <li class="flex gap-2 rounded-xl border border-line bg-paper/60 p-2.5"><span class="mathai-letter">{{ $letters[$index] }}</span><span class="min-w-0 wrap-anywhere">{{ $item }}</span></li>
                        @endforeach
                    </ol>
                </div>
                <p class="text-sm text-muted">Правильно:
                    {{ collect($pairs)->map(fn ($pair, $row) => ($row + 1).' — '.(is_numeric($pair) ? $letters[(int) $pair] : '?'))->implode(', ') }}
                </p>
            @else
                <p class="text-sm text-muted">Правильна відповідь: <span class="font-semibold text-text">{{ $short_answer !== '' ? $short_answer : '—' }}</span></p>
            @endif

            @if (trim($hint) !== '')
                <div class="mathai-feedback" data-tone="hint"><div class="theory-content"><strong>Підказка.</strong> {{ MathMarkdown::render($hint) }}</div></div>
            @endif
            @if (trim($explanation) !== '')
                <div class="mathai-feedback" data-tone="success"><div class="theory-content"><strong>Розв’язання.</strong> {{ MathMarkdown::render($explanation) }}</div></div>
            @endif
        </section>
    </form>
</div>
