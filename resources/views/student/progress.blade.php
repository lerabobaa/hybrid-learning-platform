@use('App\Support\TopicProgress')

@php
    $circumference = 2 * M_PI * 40;
@endphp

@component('layouts.app', [
    'title' => 'Прогрес теми · '.$subject->title,
    'activeSubject' => $subject,
    'plan' => $plan,
    'activeTopicId' => $topic?->id,
    'activity' => $activity,
])
    <div class="topic-progress">
        @if (! $topic)
            <section class="my-plan-card px-4 py-10 text-center">
                <h1 class="topic-progress-empty-title">Прогрес теми</h1>
                <p class="my-plan-meta mt-2">У плані ще немає матеріалів.</p>
            </section>
        @else
            @php
                $planUrl = route('subjects.show', [$subject, 'topic' => $topic->id]);
                [$stateLabel, $state] = match (true) {
                    $progress->total > 0 && $progress->passed === $progress->total => ['Тему завершено', 'done'],
                    $progress->percent > 0 => ['У процесі', 'active'],
                    default => ['Ще не розпочато', 'idle'],
                };
            @endphp

            <a href="{{ $planUrl }}" class="topic-progress-back md:hidden" wire:navigate>
                <x-icon name="back" class="size-4" /> План
            </a>

            <header class="topic-progress-header">
                <div class="min-w-0">
                    <p>Тема {{ $plan->topicNumbers[$topic->id] }} з {{ $plan->topics->count() }} · Прогрес</p>
                    <h1>{{ $topic->topic->title }}</h1>
                    <a href="{{ $planUrl }}" class="topic-progress-plan-link" wire:navigate>До плану теми</a>
                </div>

                <section class="topic-progress-total" aria-labelledby="topic-total-title" data-state="{{ $state }}">
                    <svg viewBox="0 0 96 96" role="img" aria-label="Виконано {{ $progress->percent }}% теми">
                        <circle cx="48" cy="48" r="40" class="topic-progress-ring-track" />
                        <circle cx="48" cy="48" r="40" class="topic-progress-ring-value"
                            stroke-dasharray="{{ round($circumference * $progress->percent / 100, 2) }} {{ round($circumference, 2) }}"
                            transform="rotate(-90 48 48)" />
                        <text x="48" y="55" text-anchor="middle">{{ $progress->percent }}%</text>
                    </svg>
                    <div class="grid gap-1">
                        <h2 id="topic-total-title">Загальний прогрес</h2>
                        <p class="topic-progress-total-count">{{ $progress->passed }} з {{ trans_choice('learning.steps', $progress->total) }}</p>
                        <span class="topic-progress-chip">{{ $stateLabel }}</span>
                    </div>
                    <progress class="plan-progress topic-progress-bar @if ($state === 'done') plan-progress-complete @endif"
                        value="{{ $progress->percent }}" max="100" aria-label="Виконано теми"></progress>
                </section>
            </header>

            <section class="my-plan-card topic-progress-card" aria-labelledby="topic-skills-title">
                <h2 id="topic-skills-title">Навички теми</h2>
                <p class="topic-progress-lead">Теорія дає до {{ TopicProgress::SKILL_WEIGHTS['theory'] }}% навички, практика — до {{ TopicProgress::SKILL_WEIGHTS['practice'] }}%, тести — до {{ TopicProgress::SKILL_WEIGHTS['test'] }}% з урахуванням результату.</p>

                @if ($progress->skills->isEmpty())
                    <p class="my-plan-meta">Для матеріалів цієї теми ще не вказано навичок.</p>
                @else
                    <ul class="topic-skills">
                        @foreach ($progress->skills as $skill)
                            <li class="topic-skill" data-skill-level="{{ $skill['level'] }}">
                                <div class="min-w-0">
                                    <p class="topic-skill-name">{{ $skill['name'] }}</p>
                                    <p class="topic-skill-note">{{ $skill['note'] }}</p>
                                </div>
                                <progress class="topic-skill-bar" value="{{ $skill['percent'] }}" max="100" aria-label="{{ $skill['name'] }}"></progress>
                                <span class="topic-skill-percent">{{ $skill['percent'] }}%</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <section class="topic-learning" aria-labelledby="topic-learning-title">
                <h2 id="topic-learning-title">Як ти вчишся</h2>
                @php
                    $accuracy = $progress->accuracy;
                    $pace = $progress->pace;
                    $hints = $progress->hints;
                    $repeats = $progress->repeatedErrors;
                @endphp
                <div class="topic-learning-grid">
                    <article class="topic-learning-card" @if ($accuracy['percent'] !== null && $accuracy['percent'] < 60) data-attention @endif>
                        <h3>Точність</h3>
                        <p class="topic-learning-value">{{ $accuracy['percent'] === null ? '—' : $accuracy['percent'].'%' }}</p>
                        <p class="topic-learning-note">
                            {{ $accuracy['total'] ? $accuracy['correct'].' з '.$accuracy['total'].' відповідей у практиках і тестах' : 'Ще немає перевірених відповідей' }}
                        </p>
                    </article>

                    <article class="topic-learning-card" @if ($pace['percent'] >= 25) data-attention @endif>
                        <h3>Поспіх</h3>
                        <p class="topic-learning-value">{{ $pace['percent'] === null ? '—' : $pace['percent'].'%' }}</p>
                        <p class="topic-learning-note">
                            @if ($pace['total'] === 0)
                                Ще немає завершених уроків
                            @elseif ($pace['rushed'] === 0)
                                Усі {{ $pace['total'] }} без поспіху
                            @else
                                {{ $pace['rushed'] }} з {{ $pace['total'] }} набагато швидше, ніж заплановано, або тест завершено зарано з негативним результатом
                            @endif
                        </p>
                    </article>

                    <article class="topic-learning-card">
                        <h3>Підказки</h3>
                        <p class="topic-learning-value">{{ $hints['steps'] ? $hints['withHints'].' з '.$hints['steps'] : '—' }}</p>
                        <p class="topic-learning-note">
                            @if ($hints['steps'] === 0)
                                Ще немає перевірених кроків практики
                            @elseif ($hints['withHints'] === 0)
                                Усі кроки практики без підказок
                            @else
                                кроків із підказками · відкрито підказок: {{ $hints['used'] }}
                            @endif
                        </p>
                    </article>

                    <article class="topic-learning-card" @if ($repeats['count'] > 0) data-attention @endif>
                        <h3>Повторні помилки</h3>
                        <p class="topic-learning-value">{{ $repeats['count'] }}</p>
                        <p class="topic-learning-note">
                            {{ $repeats['count'] > 0 ? 'Найчастіше: «'.$repeats['top'].'»' : 'Помилки під час повторних спроб не повторювалися' }}
                        </p>
                    </article>
                </div>
            </section>
        @endif
    </div>
@endcomponent
