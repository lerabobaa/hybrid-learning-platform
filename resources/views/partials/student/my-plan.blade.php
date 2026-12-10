@use('App\Enums\PlanItemType')
@use('App\Support\StudentPlanActivity')

@php
    $firstName = Str::of(auth()->user()->name)->trim()->before(' ');
    $examCountdown = $activity->examCountdown();
    $remaining = $plan->remainingMinutes();
    $nextTopics = $plan->upcomingTopics()->take(2);
    $weekdays = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Нд'];
    $required = $topic?->requiredItems()->count() ?? 0;
    $completed = $topic?->requiredItems()->filter->hasCompletedOnce()->count();
    $stepNumber = 0;
@endphp

<header class="my-plan-header">
    <p>Привіт, {{ $firstName }} · <time datetime="{{ $activity->today->toDateString() }}">{{ $activity->today->isoFormat('dddd, D MMMM') }}</time></p>
    <div class="my-plan-title">
        <h1>Мій план</h1>
        <div class="my-plan-pills">
            <span class="my-plan-pill my-plan-streak">{{ $activity->streakLabel() }}</span>
            <span class="my-plan-pill">{{ $examCountdown ?? 'Залишилося на весь предмет ≈ '.$remaining.' хв' }}</span>
        </div>
    </div>
</header>

<div class="my-plan-grid">
    <div class="min-w-0">
        @if ($topic)
            <section class="my-plan-card my-plan-topic" aria-labelledby="my-plan-topic-title">
                <div class="my-plan-card-line">
                    <p>Тема {{ $plan->topicNumbers[$topic->id] }} з {{ $plan->topics->count() }}</p>
                    <a href="{{ route('subjects.progress', [$subject, 'topic' => $topic->id]) }}" wire:navigate>Прогрес теми</a>
                </div>
                <h2 id="my-plan-topic-title">{{ $topic->topic->title }}</h2>
                @if ($required > 0)
                    <progress class="plan-progress" aria-label="Прогрес теми" value="{{ $completed }}" max="{{ $required }}"></progress>
                    <div class="my-plan-card-line" title="{{ $completed }}/{{ $required }} · {{ (int) round($completed * 100 / $required) }}%">
                        <span>{{ $completed }} з {{ $required }} кроків</span>
                        <span>≈ {{ $plan->remainingMinutes($topic) }} хв до кінця теми</span>
                    </div>
                @endif
            </section>

            <ol id="topic-steps" class="my-plan-card my-plan-steps" aria-labelledby="my-plan-topic-title">
                @foreach ($topic->items as $entry)
                    @php
                        $item = $entry->item;
                        $isPractice = $item->type === PlanItemType::Practice;
                        $pcOnly = $item->isPcOnlyPractice();
                        $isTest = $item->type === PlanItemType::Test;
                        $isCurrent = $entry->is($plan->current);
                        $entryUrl = $plan->canOpen($entry) ? route($entry->showRouteName(), [$subject, $entry]) : null;
                        $stepNumber += (int) ! $pcOnly;
                        $practicePercent = $isPractice ? $entry->completedPracticePercent() : null;
                        [$practiceLevel, $practiceIcon, $practiceFeedback] = match (true) {
                            $practicePercent === null => [null, null, null],
                            $practicePercent >= 90 => ['excellent', 'star', 'Виконано відмінно'],
                            $practicePercent >= 75 => ['good', 'check', 'Добре, є що покращити'],
                            $practicePercent >= 60 => ['fair', 'retry', 'Непогано, варто повторити'],
                            default => ['low', 'flag', 'Є над чим попрацювати'],
                        };
                        $stepIcon = match (true) {
                            $practiceIcon !== null => $practiceIcon,
                            $isPractice && ! $entry->completed_at && $entry->hasCompletedOnce() => 'retry',
                            $entry->completed_at !== null => 'check',
                            $isTest => 'test',
                            $isPractice => 'practice',
                            default => 'book',
                        };
                    @endphp

                    <li @class(['my-plan-step', 'my-plan-step-current' => $isCurrent])
                        @if ($isCurrent) aria-current="step" @endif
                        @if ($practiceLevel) data-practice-result="{{ $practiceLevel }}" @endif>
                        <span @class(['my-plan-step-icon', 'my-plan-step-number' => $isCurrent, 'my-plan-step-done' => ! $isPractice && $entry->hasCompletedOnce()]) aria-hidden="true">
                            @if ($isCurrent)
                                {{ $stepNumber }}
                            @else
                                <x-icon :name="$stepIcon" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            @if ($isCurrent)
                                <p class="my-plan-now">Зараз</p>
                            @endif
                            @if ($entryUrl)
                                <a class="my-plan-step-title" href="{{ $entryUrl }}" wire:navigate>{{ $item->title }}</a>
                            @else
                                <span class="my-plan-step-title">{{ $item->title }}</span>
                            @endif
                            @if ($isPractice)
                                @include('partials.student.practice-plan-summary')
                            @else
                                <p class="my-plan-meta">
                                    {{ $item->type->label() }}
                                    @if ($isTest)
                                        · Питань: {{ $item->test_question_count }} · {{ $item->expected_minutes }} хв
                                        @if ($item->is_final_test) · Обов’язковий @endif
                                    @else
                                        · <span title="Рекомендовано ≈ {{ $item->expected_minutes }} хв">≈ {{ $item->expected_minutes }} хв</span>
                                    @endif
                                    @if ($entry->hasStarted())
                                        · Витрачено {{ $entry->viewed_ms ? StudentPlanActivity::duration($entry->viewed_ms) : '< 1 с' }}
                                    @endif
                                </p>
                                @if ($isTest && $entry->test_attempts_count > 1)
                                    <p class="mt-1 text-sm text-muted">Повторних спроб: {{ $entry->test_attempts_count - 1 }}</p>
                                @endif
                            @endif
                        </div>
                        @if ($isCurrent)
                            <a href="{{ $entryUrl }}" class="action action-primary my-plan-continue" wire:navigate>{{ $plan->items->contains->hasStarted() ? 'Продовжити' : 'Почати план' }}</a>
                        @elseif ($entry->completed_at)
                            <div class="my-plan-step-end">
                                @if ($isPractice)
                                    @include('partials.student.practice-restart')
                                @else
                                    Пройдено
                                @endif
                            </div>
                        @elseif ($isTest && $entryUrl)
                            <a href="{{ $entryUrl }}" class="action action-secondary my-plan-continue" wire:navigate>До тесту</a>
                        @elseif ($entry->hasCompletedOnce())
                            <span class="my-plan-step-end">Повторна спроба</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        @else
            <section class="my-plan-card px-4 py-10 text-center">
                <h2>У плані ще немає матеріалів</h2>
                <p class="my-plan-meta mt-2">Дата початку навчання · <time datetime="{{ $enrollment->started_at->toDateString() }}">{{ $enrollment->started_at->isoFormat('D MMMM YYYY') }}</time></p>
            </section>
        @endif
    </div>

    <aside class="my-plan-summary" aria-label="Прогрес навчання">
        <section id="weekly-progress" class="my-plan-card my-plan-summary-card" aria-labelledby="weekly-progress-title">
            <h2 id="weekly-progress-title">{{ $activity->showingPreviousWeek ? 'Минулий тиждень' : 'Цей тиждень' }}</h2>
            <ol class="my-plan-week">
                @foreach ($activity->week as $day)
                    @php
                        $dayLabel = $day['date']->isoFormat('dddd, D MMMM').' · '.trans_choice('learning.steps', $day['steps']);
                    @endphp
                    <li title="{{ $dayLabel }}" @if ($day['date']->isSameDay($activity->today)) aria-current="date" @endif>
                        <span class="sr-only">{{ $dayLabel }}</span>
                        <span aria-hidden="true">{{ $weekdays[$loop->index] }}</span>
                        <span class="my-plan-day" data-activity="{{ min(4, $day['steps']) }}" aria-hidden="true"></span>
                    </li>
                @endforeach
            </ol>
            <p class="my-plan-meta">{{ StudentPlanActivity::duration($activity->weeklyViewedMs) }} навчання · {{ trans_choice('learning.topics_studied', $activity->weeklyTopics) }}</p>
        </section>

        <section class="my-plan-card my-plan-summary-card" aria-labelledby="upcoming-topics-title">
            <h2 id="upcoming-topics-title">Далі в програмі</h2>
            @forelse ($nextTopics as $nextTopic)
                <div class="my-plan-upcoming">
                    <a href="{{ route('subjects.show', [$subject, 'topic' => $nextTopic->id]) }}" wire:navigate>{{ $plan->topicNumbers[$nextTopic->id] }}. {{ $nextTopic->topic->title }}</a>
                    <span>≈ {{ StudentPlanActivity::duration($plan->remainingMinutes($nextTopic) * 60_000) }}</span>
                </div>
            @empty
                <p class="my-plan-meta">{{ $plan->current ? 'Це остання тема в плані.' : ($plan->items->isEmpty() ? 'Теми ще не додано.' : 'Усі теми опрацьовано.') }}</p>
            @endforelse
            @if ($examCountdown)
                <p class="my-plan-meta mt-3">Залишилося на весь предмет ≈ {{ $remaining }} хв</p>
            @endif
        </section>
    </aside>
</div>
