@php
    $title = $material->title;
    $planUrl = route('subjects.show', [$subject, 'topic' => $entry->enrollment_plan_topic_id]);
    $practiceUrl = route('subjects.practice.show', [$subject, $entry]);
    $completed = $entry->completed_at !== null;
    $nextUrl = $next ? route($next->showRouteName(), [$subject, $next]) : route('subjects.show', $subject);
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    @include('partials.head')
    @livewireStyles
</head>
<body class="practice-page">
    <main data-viewed-ms="{{ $entry->viewed_ms }}"
        @if ($steps) data-structured-practice data-attempt-started-ms="{{ $attemptStartedMs }}" @endif
        @unless ($completed)
            data-practice-reader data-practice-attempt="{{ $entry->practice_attempt }}"
            data-plan-url="{{ $planUrl }}" @if ($steps) data-summary-url="{{ $practiceUrl }}" @endif
            data-track-url="{{ route('subjects.practice.track', [$subject, $entry]) }}"
            data-complete-url="{{ route('subjects.practice.complete', [$subject, $entry]) }}"
            data-progress-url="{{ route('subjects.practice.progress.show', [$subject, $entry]) }}"
            data-step-url="{{ route('subjects.practice.step.update', [$subject, $entry]) }}"
        @endunless>
        @if ($steps)
            <script type="application/json" data-practice-source>{!! \Illuminate\Support\Js::encode([
                'code' => $completed ? [] : \Illuminate\Support\Arr::only($material->practiceCode(), ['html', 'css', 'javascript']),
                'steps' => $steps,
                'progress' => $progress,
                'completed' => $completed,
            ]) !!}</script>
            @include('partials.practice.player', ['preview' => false])
        @else
            @include('partials.practice.legacy-player')
        @endif
    </main>
    @livewireScripts
</body>
</html>
