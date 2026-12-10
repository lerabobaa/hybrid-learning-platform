@use('App\Models\TestAttempt')

@php
    $title = $material->title;
    $planUrl = route('subjects.show', [$subject, 'topic' => $entry->enrollment_plan_topic_id]);
    $testUrl = route('subjects.test.show', [$subject, $entry]);
    $inProgress = $attempt && ! $attempt->finished_at;
    $remainingSeconds = $inProgress ? max(0, (int) ceil(now()->diffInSeconds($attempt->expires_at, false))) : 0;
    $letters = ['А', 'Б', 'В', 'Г', 'Д', 'Е', 'Є', 'Ж', 'З', 'И', 'І', 'Ї'];
@endphp

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body class="test-page">
    <header class="test-toolbar">
        <a href="{{ $planUrl }}" class="test-exit" @if ($inProgress) data-test-exit title="Час продовжує спливати після виходу" @endif>
            <x-icon name="chevron-left" class="size-4" /> До плану
        </a>
        <h1>{{ $material->title }}</h1>
        <span class="test-badge">{{ $material->is_final_test ? 'Обов’язковий · без підказок' : 'Без підказок' }}</span>
        @if ($inProgress)
            <span class="test-time" aria-label="Залишилося часу">
                <x-icon name="timer" class="size-4" />
                <span id="test-clock" role="timer" data-seconds="{{ $remainingSeconds }}">{{ sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) }}</span>
            </span>
        @endif
    </header>

    @if ($inProgress)
        <main class="test-grid" data-test-player data-theory-math data-show-url="{{ $testUrl }}"
            data-save-url="{{ route('subjects.test.update', [$subject, $entry, $attempt]) }}" data-index="{{ $attempt->question_index }}">
            <div class="min-w-0">
                @foreach ($attempt->questions as $index => $question)
                    <section data-test-question @if ($index !== $attempt->question_index) hidden @endif>
                        <div class="test-question-bar">
                            <h2 tabindex="-1">Питання {{ $loop->iteration }} з {{ $attempt->max_score }}</h2>
                            <button type="button" class="test-flag" data-test-flag aria-pressed="{{ ($attempt->flagged[$index] ?? false) ? 'true' : 'false' }}">
                                <x-icon name="flag" class="size-4" /> Повернутися пізніше
                            </button>
                        </div>
                        <div class="test-card test-prompt">
                            <div id="question-title-{{ $index }}" class="test-prompt-title">{!! $question['title'] !!}</div>
                            <div class="theory-content test-prompt-text">{!! $question['content'] !!}</div>
                        </div>

                        <fieldset class="test-answers" aria-labelledby="question-title-{{ $index }}">
                            <legend class="sr-only">Варіанти відповіді</legend>
                            @foreach ($question['options'] as $optionIndex => $option)
                                <label class="test-answer">
                                    <input type="radio" class="sr-only" name="answer-{{ $index }}" value="{{ $optionIndex }}"
                                        @checked(($attempt->answers[$index] ?? null) === $optionIndex)>
                                    <span class="test-letter" aria-hidden="true">{{ $letters[$optionIndex] }}</span>
                                    <span class="min-w-0 wrap-anywhere">{{ $option }}</span>
                                </label>
                            @endforeach
                        </fieldset>
                    </section>
                @endforeach

                <div class="test-controls">
                    <button type="button" class="test-button" data-test-previous @disabled($attempt->question_index === 0)>Назад</button>
                    <button type="button" class="test-button test-primary" data-test-next>{{ $attempt->question_index + 1 === $attempt->max_score ? 'Завершити' : 'Далі' }}</button>
                </div>
            </div>

            <aside class="test-rail" aria-label="Навігація тесту">
                <section class="test-card test-rail-card" aria-labelledby="question-map-title">
                    <h2 id="question-map-title">Карта питань</h2>
                    <ol class="test-map">
                        @foreach ($attempt->questions as $index => $question)
                            <li>
                                <button type="button" data-test-jump="{{ $index }}" class="test-cell"
                                    data-answered="{{ isset($attempt->answers[$index]) ? 'true' : 'false' }}"
                                    data-flagged="{{ ($attempt->flagged[$index] ?? false) ? 'true' : 'false' }}"
                                    aria-label="Питання {{ $loop->iteration }}" @if ($index === $attempt->question_index) aria-current="step" @endif>
                                    {{ $loop->iteration }}
                                </button>
                            </li>
                        @endforeach
                    </ol>
                    <div class="test-map-key">
                        <span><i data-answered="true"></i> є відповідь</span>
                        <span><i data-flagged="true"></i> повернутися</span>
                        <span><i></i> без відповіді</span>
                    </div>
                </section>
                <section class="test-card test-rail-card space-y-2.5">
                    <p data-test-status role="status" class="text-sm leading-relaxed text-muted">Відповіді зберігаються автоматично.</p>
                    <button class="test-button test-finish w-full" type="button" data-test-review>Завершити тест</button>
                </section>
            </aside>

            <dialog class="plan-dialog" data-test-review-dialog aria-labelledby="test-review-title">
                <form method="POST" action="{{ route('subjects.test.finish', [$subject, $entry, $attempt]) }}" data-test-finish-form class="space-y-4">
                    @csrf
                    <h2 id="test-review-title">Завершити тест?</h2>
                    <p class="text-sm text-muted" data-test-review-summary></p>
                    <div class="flex flex-wrap justify-end gap-2">
                        <button class="test-button" type="button" data-test-cancel>Повернутися до тесту</button>
                        <button class="test-button test-primary" type="submit">Завершити тест</button>
                    </div>
                </form>
            </dialog>
        </main>
    @else
        <main class="test-summary test-card" aria-labelledby="test-summary-title">
            @if ($attempt)
                <h2 id="test-summary-title">{{ $attempt->passed ? 'Тест пройдено' : 'Потрібна повторна спроба' }}</h2>
                <p class="test-score">{{ $attempt->percentage() }}%</p>
                <p>{{ $attempt->score }} з {{ $attempt->max_score }} правильних відповідей. Поріг проходження — {{ TestAttempt::PASS_PERCENT }}%.</p>
                @if ($attempt->finished_at->equalTo($attempt->expires_at))
                    <p class="text-muted">Час вичерпано. Питання без відповіді зараховано як неправильні.</p>
                @endif
                <p class="text-muted">Повторних спроб: {{ $attempt->number - 1 }}</p>
            @else
                <h2 id="test-summary-title">Готові розпочати?</h2>
                <dl class="test-facts">
                    <div><dt>Питань</dt><dd>{{ $material->test_question_count }}</dd></div>
                    <div><dt>Час</dt><dd>{{ $material->expected_minutes }} хв</dd></div>
                    <div><dt>Поріг проходження</dt><dd>{{ TestAttempt::PASS_PERCENT }}%</dd></div>
                </dl>
                <p class="text-muted">У кожному питанні є одна правильна відповідь. Таймер запуститься після початку тесту.</p>
            @endif
            <div class="flex flex-wrap justify-end gap-2 pt-2">
                <a href="{{ $planUrl }}" class="test-button">До плану</a>
                @if (! $attempt?->passed)
                    <form method="POST" action="{{ route('subjects.test.start', [$subject, $entry]) }}">
                        @csrf
                        <input name="previous_attempt" type="hidden" value="{{ $attempt?->id ?? 0 }}">
                        <button type="submit" class="test-button test-primary">{{ $attempt ? 'Спробувати ще раз' : 'Розпочати тест' }}</button>
                    </form>
                @elseif ($next)
                    <a href="{{ route($next->showRouteName(), [$subject, $next]) }}" class="test-button test-primary">Далі <x-icon name="arrow" class="size-4" /></a>
                @endif
            </div>
        </main>
    @endif
    @livewireScripts
</body>
</html>
