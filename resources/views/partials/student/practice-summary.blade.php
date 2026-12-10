@if ($entry->practice_max_score > 0 && (! $entry->practice_step_progress || $entry->completed_at))
    @php
        $percent = $entry->practice_score * 100 / $entry->practice_max_score;
        $feedback = match (true) {
            $percent >= 90 => 'Відмінно',
            $percent >= 75 => 'Добре',
            $percent >= 50 => 'Є що закріпити',
            default => 'Варто ще потренуватися',
        };
        $score = str_replace('.', ',', (string) (float) $entry->practice_score);
        $maxScore = str_replace('.', ',', (string) (float) $entry->practice_max_score);
    @endphp
    <p class="mt-1 text-sm font-semibold">Результат {{ $score }} / {{ $maxScore }} · {{ $feedback }}</p>
@endif

@if ($entry->practice_step_progress)
    @php($stats = \App\Support\PracticeSteps::summary($entry->practice_step_progress))
    <p class="mt-1 text-sm text-muted">Правильно {{ $stats['correct'] }} · Помилки {{ $stats['wrong'] }} · Підказки {{ $stats['hints'] }}</p>
@endif

@if ($entry->completedPracticeAttempts() > 0)
    <p class="mt-1 text-sm text-muted">Завершено спроб: {{ $entry->completedPracticeAttempts() }}</p>
@endif
