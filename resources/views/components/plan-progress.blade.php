@props(['label', 'items', 'compact' => false])

@php
    $total = $items->count();
    $completed = $items->filter->hasCompletedOnce()->count();
    $percentage = $total ? (int) round($completed * 100 / $total) : 100;
@endphp

<div {{ $attributes->class('grid gap-1.5') }} @if ($compact) title="{{ $completed }}/{{ $total }} · {{ $percentage }}%" @endif>
    <div class="flex items-baseline justify-between gap-2 text-sm font-semibold">
        <span class="min-w-0 wrap-anywhere">{{ $label }}</span>
        <span class="shrink-0 text-xs text-muted">@unless ($compact){{ $completed }}/{{ $total }} · @endunless{{ $percentage }}%</span>
    </div>
    <progress @class(['plan-progress', 'plan-progress-complete' => $completed === $total])
        value="{{ $total ? $completed : 1 }}" max="{{ max(1, $total) }}" aria-label="{{ $label }}"></progress>
</div>
