{{-- Compact per-topic progress: subtopics opened and the best test result. Expects $item from StudentProgress. --}}
@php
    $total = $item['subtopics_total'];
    $viewed = $item['subtopics_viewed'];
    $best = $item['best'];
@endphp

<div class="grid gap-1.5">
    <div class="flex items-baseline justify-between gap-2 text-sm font-semibold">
        <span>Конспекти</span>
        <span class="text-xs text-muted tabular-nums">{{ $viewed }} з {{ $total }}</span>
    </div>
    <progress @class(['plan-progress', 'plan-progress-complete' => $total > 0 && $viewed === $total])
        value="{{ $viewed }}" max="{{ max(1, $total) }}" aria-label="Переглянуто конспектів: {{ $viewed }} з {{ $total }}"></progress>
</div>

<div class="grid gap-1.5">
    <div class="flex items-baseline justify-between gap-2 text-sm font-semibold">
        <span>Тест</span>
        <span class="text-xs text-muted tabular-nums">
            @if ($best)
                Найкраще: {{ $best->percentage() }}% · {{ $best->score }} з {{ $best->max_score }} б.
            @elseif ($item['in_progress'])
                Розпочато
            @else
                Не пройдено
            @endif
        </span>
    </div>
    <progress @class(['plan-progress', 'plan-progress-complete' => $best && $best->percentage() === 100])
        value="{{ $best?->percentage() ?? 0 }}" max="100" aria-label="Найкращий результат тесту: {{ $best?->percentage() ?? 0 }}%"></progress>
</div>
