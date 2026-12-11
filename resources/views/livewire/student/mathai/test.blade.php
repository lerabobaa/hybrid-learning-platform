@use('App\Enums\MathAi\TaskType')

@php
    $letters = TaskType::LETTERS;
    $resultOf = function ($answer) {
        if (! $answer) return null;
        if ($answer->correct_first_try) return 'correct';
        if ($answer->is_correct) return 'retried';
        return $answer->points > 0 ? 'partial' : 'wrong';
    };
    $resultLabels = [
        'correct' => 'правильно з першої спроби',
        'retried' => 'правильно з підказкою',
        'partial' => 'частково правильно',
        'wrong' => 'неправильно',
    ];
@endphp

<div class="space-y-4">
    <nav aria-label="Навігація" class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
        <a href="{{ route('lessons') }}" class="text-link" wire:navigate>Уроки</a>
        <span class="text-muted" aria-hidden="true">/</span>
        <a href="{{ route('lessons.topic', $topic) }}" class="text-link" wire:navigate>{{ $topic->title }}</a>
    </nav>

    @if (! $attempt)
        {{-- Intro --}}
        <header class="panel paper-grid page-heading">
            <p class="eyebrow mb-1">Тест у форматі НМТ</p>
            <h1 class="wrap-anywhere">{{ $topic->title }}</h1>
        </header>

        <section class="panel grid gap-4 p-4 sm:p-6">
            @if ($topicTasks->isEmpty())
                <p class="text-muted">Завдань для цього тесту поки немає.</p>
            @else
                <ul class="grid gap-3 sm:grid-cols-3">
                    @foreach (TaskType::cases() as $type)
                        @php $count = $topicTasks->where('type', $type)->count(); @endphp
                        @if ($count)
                            <li class="rounded-xl border border-line p-3">
                                <p class="font-semibold">{{ $type->label() }}</p>
                                <p class="mt-1 text-sm text-muted">
                                    {{ trans_choice('mathai.tasks', $count, ['count' => $count]) }} ·
                                    {{ trans_choice('mathai.points', $type->maxPoints(), ['count' => $type->maxPoints()]) }} за кожне
                                </p>
                            </li>
                        @endif
                    @endforeach
                </ul>

                <ul class="list-disc space-y-1 ps-5 text-sm text-muted">
                    <li>Завдання з’являються по одному. Натисни «Перевірити», щоб дізнатися, чи правильна відповідь.</li>
                    <li>Після неправильної відповіді з’явиться підказка — можна спробувати ще раз. Бали нараховуються за першу спробу.</li>
                    <li>У завданнях на відповідність кожна правильна пара — 1 бал.</li>
                    <li>Прогрес зберігається: можна вийти й повернутися до тесту пізніше.</li>
                </ul>

                <div>
                    <button type="button" wire:click="start" class="action action-primary" wire:loading.attr="disabled" wire:target="start">
                        Почати тест
                    </button>
                </div>
            @endif
        </section>

        @include('livewire.student.mathai.partials.attempts', ['attempts' => $previous])
    @elseif ($task)
        {{-- Task --}}
        @php
            $position = $tasks->search(fn ($item) => $item->id === $task->id) + 1;
            $locked = $answer && ! $answer->canRetry();
            $isLast = $position === $tasks->count();
        @endphp

        <header class="panel flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
            <div>
                <p class="eyebrow">Тест · {{ $topic->title }}</p>
                <h1 class="mt-1 text-2xl">Завдання {{ $position }} з {{ $tasks->count() }}</h1>
            </div>
            <ol class="mathai-map" aria-label="Завдання тесту">
                @foreach ($tasks as $item)
                    @php $result = $resultOf($answers->get($item->id)); @endphp
                    <li data-result="{{ $result ?? 'pending' }}" @if ($item->id === $task->id) aria-current="step" @endif
                        title="Завдання {{ $loop->iteration }}{{ $result ? ': '.$resultLabels[$result] : '' }}">
                        {{ $loop->iteration }}
                    </li>
                @endforeach
            </ol>
        </header>

        <section class="panel grid gap-5 p-4 sm:p-6" wire:key="task-{{ $task->id }}">
            <div class="flex flex-wrap items-center gap-2">
                <span class="tag tag-ink">{{ $task->type->label() }}</span>
                <span class="tag">{{ trans_choice('mathai.points', $task->maxPoints(), ['count' => $task->maxPoints()]) }}</span>
            </div>

            <div class="theory-content text-lg" data-mathai-math>{{ $task->promptHtml() }}</div>

            <form wire:submit="check" class="grid gap-4">
                @if ($task->type === TaskType::SingleChoice)
                    <fieldset class="grid gap-2" data-mathai-math>
                        <legend class="sr-only">Варіанти відповіді</legend>
                        @foreach ($task->options as $index => $option)
                            <label class="mathai-option" wire:key="option-{{ $task->id }}-{{ $index }}">
                                <input type="radio" name="choice" value="{{ $index }}" wire:model="choice" class="sr-only" @disabled($locked)>
                                <span class="mathai-letter" aria-hidden="true">{{ $letters[$index] }}</span>
                                <span class="min-w-0 wrap-anywhere">{{ $option }}</span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error('choice') <p class="text-sm text-error" role="alert">{{ $message }}</p> @enderror
                @elseif ($task->type === TaskType::Matching)
                    <div class="grid gap-4 md:grid-cols-2" data-mathai-math>
                        <ol class="grid content-start gap-2">
                            @foreach ($task->options['left'] as $index => $item)
                                <li class="flex items-start gap-3 rounded-xl border border-line p-3">
                                    <span class="mathai-letter">{{ $index + 1 }}</span>
                                    <span class="min-w-0 pt-0.5 wrap-anywhere">{{ $item }}</span>
                                </li>
                            @endforeach
                        </ol>
                        <ol class="grid content-start gap-2">
                            @foreach ($task->options['right'] as $index => $item)
                                <li class="flex items-start gap-3 rounded-xl border border-line bg-paper/60 p-3">
                                    <span class="mathai-letter">{{ $letters[$index] }}</span>
                                    <span class="min-w-0 pt-0.5 wrap-anywhere">{{ $item }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="mathai-grid">
                            <caption class="sr-only">Бланк відповідей: обери літеру для кожного рядка</caption>
                            <thead>
                                <tr>
                                    <td></td>
                                    @foreach ($letters as $letter)
                                        <th scope="col">{{ $letter }}</th>
                                    @endforeach
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($task->options['left'] as $row => $item)
                                    <tr>
                                        <th scope="row">{{ $row + 1 }}</th>
                                        @foreach ($letters as $column => $letter)
                                            <td>
                                                <label>
                                                    <input type="radio" class="sr-only" name="matching-{{ $row }}" value="{{ $column }}"
                                                        wire:model="matching.{{ $row }}" @disabled($locked)
                                                        aria-label="{{ $row + 1 }} — {{ $letter }}">
                                                    <span aria-hidden="true" class="text-xs font-bold">{{ $letter }}</span>
                                                </label>
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @error('matching') <p class="text-sm text-error" role="alert">{{ $message }}</p> @enderror
                @else
                    <div class="max-w-xs">
                        <label for="short" class="text-sm font-semibold">Твоя відповідь</label>
                        <input id="short" type="text" inputmode="decimal" autocomplete="off" wire:model="short" class="field mt-1.5"
                            @disabled($locked) @error('short') aria-invalid="true" aria-describedby="short-error" @enderror>
                        <p class="mt-1.5 text-xs text-muted">Число; десятковий дріб записуй через кому, наприклад 2,5.</p>
                        @error('short') <p id="short-error" class="mt-1.5 text-sm text-error" role="alert">{{ $message }}</p> @enderror
                    </div>
                @endif

                {{-- Feedback --}}
                @if ($answer)
                    @php $result = $resultOf($answer); @endphp
                    <div class="mathai-feedback" role="status" data-mathai-math
                        data-tone="{{ $answer->is_correct ? 'success' : ($answer->canRetry() ? 'hint' : 'error') }}">
                        @if ($answer->is_correct)
                            <p class="font-semibold text-done">
                                {{ $answer->correct_first_try ? 'Правильно!' : 'Правильно з другої спроби.' }}
                                @if ($answer->correct_first_try)
                                    +{{ trans_choice('mathai.points', $answer->points, ['count' => $answer->points]) }}.
                                @else
                                    Бали нараховуються лише за першу спробу.
                                @endif
                            </p>
                        @elseif ($answer->canRetry())
                            <p class="font-semibold text-amber-800">
                                @if ($task->type === TaskType::Matching && $answer->points > 0)
                                    Правильно {{ $answer->points }} з {{ TaskType::MATCHING_ROWS }} відповідностей. Спробуй виправити решту.
                                @else
                                    Поки що неправильно. Скористайся підказкою і спробуй ще раз.
                                @endif
                            </p>
                            @if ($task->hintHtml())
                                <div class="theory-content"><strong>Підказка.</strong> {{ $task->hintHtml() }}</div>
                            @endif
                        @else
                            <p class="font-semibold text-error">Неправильно. Правильна відповідь: {{ $task->correctAnswerText() }}.</p>
                        @endif

                        @if (! $answer->canRetry() && $task->explanationHtml())
                            <div class="theory-content"><strong>Розв’язання.</strong> {{ $task->explanationHtml() }}</div>
                        @endif
                    </div>
                @endif

                <div class="flex flex-wrap gap-2">
                    @if (! $answer || $answer->canRetry())
                        <button type="submit" class="action action-primary" wire:loading.attr="disabled" wire:target="check">
                            {{ $answer ? 'Перевірити ще раз' : 'Перевірити' }}
                        </button>
                    @endif
                    @if ($answer)
                        <button type="button" wire:click="next" @class(['action', 'action-primary' => $locked, 'action-secondary' => ! $locked])
                            wire:loading.attr="disabled" wire:target="next">
                            @if (! $locked)
                                Пропустити
                            @else
                                {{ $isLast ? 'Завершити тест' : 'Наступне завдання' }}
                            @endif
                            <x-icon name="arrow" class="size-4" />
                        </button>
                    @endif
                </div>
            </form>
        </section>
    @else
        {{-- Results --}}
        @php $percentage = $attempt->percentage(); @endphp
        <header class="panel paper-grid page-heading grid gap-2">
            <p class="eyebrow">Результат тесту · {{ $topic->title }}</p>
            <h1 class="tabular-nums">{{ $attempt->score }} з {{ $attempt->max_score }} балів</h1>
            <progress @class(['plan-progress max-w-md', 'plan-progress-complete' => $percentage === 100]) value="{{ $percentage }}" max="100"
                aria-label="Результат: {{ $percentage }}%"></progress>
            <p class="text-sm text-muted">
                {{ $percentage }}% ·
                @if ($percentage >= 80) Чудовий результат!
                @elseif ($percentage >= 50) Непогано — переглянь завдання з помилками.
                @else Варто повторити шпаргалки теми і спробувати ще раз.
                @endif
            </p>
        </header>

        <section class="panel overflow-hidden" aria-labelledby="review-title">
            <h2 id="review-title" class="border-b border-line px-4 py-4 sm:px-6">Розбір відповідей</h2>
            <ol class="divide-y divide-line">
                @foreach ($tasks as $item)
                    @php
                        $itemAnswer = $answers->get($item->id);
                        $result = $resultOf($itemAnswer);
                    @endphp
                    <li class="grid gap-2 px-4 py-4 sm:px-6">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold">Завдання {{ $loop->iteration }}</span>
                            <span class="tag">{{ $item->type->shortLabel() }}</span>
                            <span @class([
                                'tag',
                                'bg-done-soft text-done' => $result === 'correct',
                                'bg-amber-50 text-amber-800' => $result === 'retried',
                                'bg-error/10 text-error' => in_array($result, ['wrong', 'partial'], true),
                            ])>{{ $result ? $resultLabels[$result] : 'без відповіді' }}</span>
                            <span class="ms-auto text-sm font-semibold tabular-nums">{{ $itemAnswer->points ?? 0 }} / {{ $item->maxPoints() }}</span>
                        </div>
                        <div class="theory-content text-sm" data-mathai-math>{{ $item->promptHtml() }}</div>
                        <p class="text-sm text-muted">
                            Твоя відповідь: <span class="font-semibold text-text">{{ $itemAnswer ? $item->responseText($itemAnswer->response) : '—' }}</span>
                            · Правильна: <span class="font-semibold text-text">{{ $item->correctAnswerText() }}</span>
                        </p>
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="start" class="action action-primary" wire:loading.attr="disabled" wire:target="start">
                <x-icon name="retry" class="size-4" /> Пройти ще раз
            </button>
            <a href="{{ route('lessons.topic', $topic) }}" class="action action-secondary" wire:navigate>До теми</a>
            <a href="{{ route('account') }}" class="action action-secondary" wire:navigate>Мій прогрес</a>
        </div>
    @endif
</div>
