@use('App\Support\PracticeSteps')
@use('App\Support\StudentPlanActivity')

@php
    $stats = PracticeSteps::summary($entry->practice_step_progress ?? []);
    $checked = $stats['correct'] + $stats['wrong'];
    $attempts = $entry->completedPracticeAttempts();
    $details = array_filter([
        $practicePercent === null ? ($entry->completed_at ? 'Практику виконано' : 'Практика') : null,
        $entry->completed_at ? null : '≈ '.$item->expected_minutes.' хв',
        $pcOnly ? 'Оптимізовано для ПК · Необов’язкова' : null,
        $entry->hasStarted() ? 'Витрачено '.($entry->viewed_ms ? StudentPlanActivity::duration($entry->viewed_ms) : '< 1 с') : null,
        $checked > 0 && ! $entry->completed_at ? 'Перевірено '.trans_choice('learning.steps', $checked) : null,
        $attempts > 0 ? 'Завершено спроб: '.$attempts : null,
    ]);
@endphp

<div class="my-plan-practice-summary">
    @if ($practicePercent !== null)
        <p class="my-plan-practice-result">
            <span class="sr-only">Результат практики</span>
            <span class="my-plan-practice-score">{{ $practicePercent }}%</span>
            <span>{{ $practiceFeedback }}</span>
        </p>
    @endif

    <p class="my-plan-meta" @unless ($entry->completed_at) title="Рекомендовано ≈ {{ $item->expected_minutes }} хв" @endunless>{{ implode(' · ', $details) }}</p>
</div>
