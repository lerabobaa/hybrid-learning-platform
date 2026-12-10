@use('App\Support\TestQuestionBank')

@php
    $editing = isset($item);
    $bank = old('question_bank');
    $questions = old('questions') ?? (is_string($bank) ? json_decode($bank, true) : null) ?? ($item ?? null)?->testQuestions() ?? [[]];
    $questions = is_array($questions) ? array_values(array_filter($questions, 'is_array')) : [];
    $questions = array_slice($questions ?: [[]], 0, TestQuestionBank::MAX_QUESTIONS);
@endphp

@component('layouts.admin', ['title' => $editing ? 'Редагувати тест' : 'Додати тест'])
    <div class="space-y-4">
        <a class="text-link inline-flex items-center gap-2 text-sm" href="{{ route('admin.subjects.plan', $subject) }}" wire:navigate>
            <x-icon name="back" class="size-4" /> Навчальний план
        </a>

        <header class="panel paper-grid page-heading">
            <p class="eyebrow mb-1">{{ $subject->title }}</p>
            <h1>{{ $editing ? 'Редагувати тест' : 'Додати тест' }}</h1>
        </header>

        @include('partials.plan-status')

        <form class="panel space-y-5 p-4 sm:p-6" method="POST" data-test-bank
            data-question-limit="{{ TestQuestionBank::MAX_QUESTIONS }}" data-option-limit="{{ TestQuestionBank::MAX_OPTIONS }}"
            action="{{ $editing ? route('admin.subjects.test.update', [$subject, $item]) : route('admin.subjects.test.store', $subject) }}">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            @include('admin.plan-item-fields', ['durationLabel' => 'Ліміт часу (хв)'])

            <div class="flex flex-wrap items-end gap-4">
                <label class="text-sm font-semibold">
                    Випадкових питань для учня
                    <input class="field mt-1.5" type="number" name="test_question_count" min="1" max="{{ TestQuestionBank::MAX_QUESTIONS }}"
                        value="{{ old('test_question_count', $item->test_question_count ?? 1) }}" required>
                </label>
                <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
                    <input type="hidden" name="is_final_test" value="0">
                    <input type="checkbox" name="is_final_test" class="size-4 accent-ink" value="1"
                        @checked(old('is_final_test', $item->is_final_test ?? false))>
                    Підсумковий тест теми
                </label>
            </div>
            <p class="text-sm text-muted">Поріг проходження — {{ \App\Models\TestAttempt::PASS_PERCENT }}%. Підсумковий тест відкриває доступ до наступної теми після успішної спроби.</p>

            <section class="space-y-3" aria-labelledby="test-bank-title">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="test-bank-title">Банк питань <span data-bank-count class="text-sm text-muted"></span></h2>
                    <x-button type="button" variant="secondary" data-bank-add-question>Додати питання</x-button>
                </div>
                <details class="rounded-xl border border-line bg-paper p-3">
                    <summary class="cursor-pointer text-sm font-semibold">Імпортувати питання з JSON</summary>
                    <p class="mt-3 text-sm text-muted">Виберіть файл із масивом питань. Імпорт додає їх до банку. Нумерація варіантів для поля <code>correct_option</code> починається з 1.</p>
                    <pre class="my-3 overflow-auto rounded-lg bg-white p-3 text-xs">[{"title":"Множини чисел","content":"До якої множини належить число 5?","options":["Натуральні","Ірраціональні"],"correct_option":1}]</pre>
                    <input type="file" accept=".json,application/json" data-bank-import aria-label="JSON-файл із питаннями" class="max-w-full text-sm">
                    <p class="mt-2 text-sm" data-bank-import-status role="status"></p>
                </details>

                <div class="space-y-3" data-bank-questions>
                    @foreach ($questions as $index => $question)
                        @include('admin.test-question', ['open' => $loop->first || $errors->has("questions.{$index}.*")])
                    @endforeach
                </div>
                <template data-bank-question-template>
                    @include('admin.test-question', ['index' => '__QUESTION__', 'question' => []])
                </template>
                <template data-bank-option-template>
                    @include('admin.test-option', ['index' => '__QUESTION__', 'optionIndex' => '__OPTION__', 'option' => '', 'question' => []])
                </template>
            </section>

            <x-button>{{ $editing ? 'Зберегти тест' : 'Додати до плану' }}</x-button>
        </form>
    </div>
@endcomponent
