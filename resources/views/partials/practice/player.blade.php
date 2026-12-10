<header class="practice-toolbar">
    @unless ($preview)
        @include('partials.practice.toolbar-heading')
    @endunless
    <div class="practice-steps" data-practice-steps>
        <div class="practice-segments" data-step-segments aria-hidden="true"></div>
        <span data-step-count></span>
    </div>
</header>

<div class="practice-grid">
    <div class="min-w-0">
        <section class="practice-prompt" data-step-prompt hidden>
            <h2 data-step-title tabindex="-1"></h2>
            <p data-step-description hidden></p>
        </section>
        <div data-activity-slot></div>

        <section class="practice-result" data-practice-result hidden>
            <h2 data-result-title tabindex="-1">{{ $completed ? 'Практику завершено' : 'Усі завдання перевірено' }}</h2>
            <ul class="practice-result-steps" data-result-steps></ul>
            @if ($completed && ! $preview)
                <div class="practice-controls">
                    @include('partials.student.practice-restart')
                    <a href="{{ $nextUrl }}" class="practice-button practice-primary" wire:navigate>{{ $next ? 'Далі' : 'До плану' }} <x-icon name="arrow" class="size-4" /></a>
                </div>
            @else
                <button type="button" class="practice-button practice-primary" data-complete>Завершити практику</button>
            @endif
        </section>

        <div class="practice-feedback" data-practice-feedback hidden>
            <p data-feedback-title role="status"></p>
            <p data-feedback-detail hidden></p>
            <button type="button" class="practice-button practice-primary" data-next-step>Далі <x-icon name="arrow" class="size-4" /></button>
        </div>

        <p data-reading-status class="practice-error" role="status" hidden></p>

        @if (! $preview && ! $completed && $material->isPcOnlyPractice())
            <p class="practice-device">
                Оптимізовано для ПК · Необов’язкова
                <a class="practice-exit" href="{{ $nextUrl }}" wire:navigate>Виконати пізніше</a>
            </p>
        @endif
    </div>

    <aside class="practice-rail" aria-label="Підказки й прогрес практики">
        <section class="practice-card practice-time">
            <span data-clock-label>Час на завдання</span>
            <strong data-practice-clock role="timer">0:00</strong>
        </section>
        @unless ($preview)
            @include('partials.student.skills-card', ['cardClass' => 'practice-card', 'lead' => 'Це завдання тренує:'])
        @endunless
        <section class="practice-card" data-practice-hints hidden>
            <h2>Підказки</h2>
            <ol data-hint-list aria-live="polite"></ol>
            <button type="button" class="practice-button" data-take-hint>Взяти підказку</button>
            <p class="practice-muted">Підказки не знижують бал.</p>
        </section>
        <section class="practice-card" aria-live="polite" aria-atomic="true">
            <h2 data-progress-title>{{ $completed ? 'Результат практики' : 'Секція поки що' }}</h2>
            <p data-practice-totals>0 правильно · 0 помилок</p>
            <p class="practice-muted" data-hint-total>Використано підказок 0</p>
            <p class="practice-muted" data-practice-total-time hidden></p>
            @if (! $preview && $entry->completedPracticeAttempts() > 0)
                <p class="practice-muted">Завершено спроб: {{ $entry->completedPracticeAttempts() }}</p>
            @endif
        </section>
    </aside>
</div>
