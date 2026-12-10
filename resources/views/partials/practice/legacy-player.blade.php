@php($seconds = intdiv($entry->viewed_ms, 1000))
<header class="practice-toolbar">
    @include('partials.practice.toolbar-heading')
    <div class="practice-steps">
        <div class="practice-segments" aria-hidden="true"><span data-state="{{ $completed ? 'correct' : 'current' }}"></span></div>
        <span aria-label="Завдання 1 з 1">1 з 1</span>
    </div>
</header>

<div class="practice-grid">
    <div class="min-w-0">
        <div data-practice-player data-progress-url="{{ route('subjects.practice.progress.show', [$subject, $entry]) }}"
            data-practice-attempt="{{ $entry->practice_attempt }}">
            <script type="application/json" data-practice-source>{!! \Illuminate\Support\Js::encode($material->practiceCode()) !!}</script>
            <iframe data-practice-frame sandbox="allow-scripts" referrerpolicy="no-referrer"
                class="practice-legacy-frame" title="{{ $material->title }}"></iframe>
        </div>
        <div class="practice-controls mt-3">
            @if ($completed)
                @include('partials.student.practice-restart')
                <a href="{{ $nextUrl }}" class="practice-button practice-primary" wire:navigate>{{ $next ? 'Далі' : 'До плану' }}</a>
            @else
                <button type="button" class="practice-button practice-primary" data-complete>Завершити практику <x-icon name="arrow" class="size-4" /></button>
                @if ($material->isPcOnlyPractice())
                    <a href="{{ $nextUrl }}" class="practice-button" wire:navigate>Виконати пізніше</a>
                @endif
            @endif
        </div>
        <p data-reading-status class="practice-error" role="status" hidden></p>

        @unless ($completed)
            <dialog data-reading-dialog class="plan-dialog" aria-labelledby="practice-dialog-title" aria-describedby="practice-dialog-description">
                <div class="space-y-3">
                    <h2 id="practice-dialog-title">Ще трохи часу на практику?</h2>
                    <div id="practice-dialog-description" class="space-y-2 text-sm leading-relaxed text-muted">
                        <p>Ваш час роботи — <strong data-viewed-time></strong>. Рекомендований час — <strong data-recommended-time></strong>.</p>
                        <p>Можете ще попрацювати або завершити практику й перейти далі.</p>
                    </div>
                    <div class="flex flex-wrap justify-end gap-2 pt-1">
                        <form method="dialog"><x-button variant="secondary" autofocus>Ще попрацювати</x-button></form>
                        <x-button type="button" data-confirm>Все одно завершити</x-button>
                    </div>
                </div>
            </dialog>
        @endunless
    </div>
    <aside class="practice-rail" aria-label="Прогрес практики">
        <section class="practice-card practice-time">
            <span>Час практики</span>
            <strong data-reading-clock role="timer">{{ sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60) }}</strong>
        </section>
        @include('partials.student.skills-card', ['cardClass' => 'practice-card', 'lead' => 'Це завдання тренує:'])
        <section class="practice-card">
            <h2>{{ $completed ? 'Практику завершено' : 'Прогрес практики' }}</h2>
            <p class="practice-muted">Рекомендовано ≈ {{ $material->expected_minutes }} хв</p>
            @if ($material->isPcOnlyPractice())
                <p class="practice-muted">Оптимізовано для ПК · Необов’язкова</p>
            @endif
            @include('partials.student.practice-summary')
        </section>
    </aside>
</div>
