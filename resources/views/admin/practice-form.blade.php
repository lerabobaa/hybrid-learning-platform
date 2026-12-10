@php
    $editing = isset($item);
    $heading = $editing ? 'Редагувати практику' : 'Додати практику';
    $code = $editing ? $item->practiceCode() : [];
    $requiresSteps = ! $editing || ! empty($code['steps']);
    $stepsJson = old('practice_steps', isset($code['steps']) ? json_encode($code['steps'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '');
@endphp

@component('layouts.admin', ['title' => $heading])
    <div class="space-y-4">
        <a class="text-link inline-flex items-center gap-2 text-sm" href="{{ route('admin.subjects.plan', $subject) }}" wire:navigate>
            <x-icon name="back" class="size-4" /> Навчальний план
        </a>
        <header class="panel paper-grid page-heading">
            <p class="eyebrow mb-1">{{ $subject->title }}</p>
            <h1>{{ $heading }}</h1>
        </header>

        @include('partials.plan-status')

        <form class="panel space-y-5 p-4 sm:p-6" method="POST" data-practice-editor
            action="{{ $editing ? route('admin.subjects.practice.update', [$subject, $item]) : route('admin.subjects.practice.store', $subject) }}">
            @csrf
            @if ($editing)
                @method('PATCH')
            @endif

            @include('admin.plan-item-fields')

            @php($pcOnly = (bool) old('is_pc_only', $item->is_pc_only ?? false))
            <div class="max-w-sm">
                <label class="block text-sm font-semibold">
                    Сумісність із пристроями
                    <select class="field mt-1.5 font-normal" name="is_pc_only" aria-describedby="practice-device-help">
                        <option value="0" @selected(! $pcOnly)>Телефон і ПК</option>
                        <option value="1" @selected($pcOnly)>Лише ПК</option>
                    </select>
                </label>
                <p id="practice-device-help" class="mt-1.5 text-sm text-muted">Практика для ПК буде необов’язковою в плані учня.</p>
            </div>

            <section class="space-y-3" aria-labelledby="practice-code-title">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="practice-code-title">Код інтерактивної практики</h2>
                    <x-button type="button" variant="secondary" data-preview-open>Попередній перегляд</x-button>
                </div>
                <details class="rounded-xl border border-line px-3 py-2 text-sm" @unless ($editing) open @endunless>
                    <summary class="cursor-pointer font-semibold">Інструкція для ШІ</summary>
                    <p class="mt-2 text-muted">Скопіюйте інструкцію до ШІ-чату, заповніть дані про урок і вставте отримані блоки у відповідні поля.</p>
                    <textarea class="field mt-2 min-h-48 resize-y font-mono text-sm" aria-label="Інструкція для ШІ"
                        data-practice-ai-prompt readonly spellcheck="false">@include('admin.practice-ai-prompt')</textarea>
                    <div class="mt-2 flex flex-wrap items-center gap-2">
                        <x-button variant="secondary" type="button" data-copy-practice-prompt>Скопіювати інструкцію</x-button>
                        <p data-copy-status class="text-muted" role="status"></p>
                    </div>
                </details>

                <div>
                    <label for="practice-steps" class="block text-sm font-semibold">Кроки (JSON)</label>
                    <textarea id="practice-steps" name="practice_steps" data-practice-steps-field
                        data-max-steps="{{ \App\Support\PracticeSteps::MAX_STEPS }}" data-max-hints="{{ \App\Support\PracticeSteps::MAX_HINTS }}"
                        class="field mt-1.5 min-h-32 resize-y font-mono font-normal" spellcheck="false" dir="ltr"
                        maxlength="{{ \App\Models\SubjectPlanItem::PRACTICE_CODE_LIMIT }}" @required($requiresSteps)
                        aria-describedby="practice-steps-help">{{ is_string($stepsJson) ? $stepsJson : '' }}</textarea>
                    <p id="practice-steps-help" class="mt-1.5 text-sm text-muted">
                        @if ($requiresSteps)
                            Один крок відповідає одному результату перевірки. Зберігайте ідентифікатори кроків, коли зміст завдань залишається тим самим.
                        @else
                            Ця вправа використовує попередній формат. Щоб додати кроки, заповніть JSON і оновіть код відповідно до інструкції.
                        @endif
                    </p>
                    <p data-preview-error class="mt-2 text-sm text-error" role="status" hidden></p>
                </div>
                <div class="grid gap-3 xl:grid-cols-3">
                    @foreach (['html' => 'HTML', 'css' => 'CSS', 'javascript' => 'JavaScript'] as $language => $label)
                        @php($value = old('practice_'.$language, $code[$language] ?? ''))
                        <label class="block min-w-0 text-sm font-semibold" for="practice-{{ $language }}">
                            {{ $label }}
                            <textarea id="practice-{{ $language }}" name="practice_{{ $language }}" data-practice-code="{{ $language }}"
                                class="field mt-1.5 min-h-56 resize-y font-mono font-normal" spellcheck="false" dir="ltr"
                                maxlength="{{ \App\Models\SubjectPlanItem::PRACTICE_CODE_LIMIT }}" @required($language === 'html' || ($language === 'javascript' && $requiresSteps))>{{ is_string($value) ? $value : '' }}</textarea>
                        </label>
                    @endforeach
                </div>

                @unless ($requiresSteps)
                <details class="rounded-xl border border-line px-3 py-2 text-sm">
                    <summary class="cursor-pointer font-semibold">Збереження прогресу в попередньому форматі</summary>
                    <p class="mt-2 text-muted">
                        <code>await practice.load()</code> повертає збережений JSON або <code>null</code>.
                        <code>await practice.save(data)</code> зберігає прогрес поточної спроби. Максимальний розмір JSON — 64 КБ.
                        Додайте <code>{ score, maxScore }</code> другим аргументом, щоб одночасно оновити бали в плані учня.
                        Дочекайтеся завершення <code>save()</code>, перш ніж показувати учневі, що результат збережено.
                    </p>
                    <pre class="mt-2 overflow-x-auto rounded-lg bg-paper p-3"><code>const progress = await practice.load() ?? { answers: {} };
await practice.save({ ...progress, answers }, { score, maxScore });</code></pre>
                    <p class="mt-2 text-muted">Викликайте ці методи в асинхронній функції. Поле HTML також приймає повний HTML-документ із вбудованими стилями та скриптами.</p>
                </details>
                @endunless
            </section>

            <x-button>{{ $editing ? 'Зберегти практику' : 'Додати до плану' }}</x-button>

            <dialog data-preview-dialog class="plan-dialog practice-preview-dialog" aria-labelledby="practice-preview-title">
                <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                    <div>
                        <h2 id="practice-preview-title">Попередній перегляд практики</h2>
                        <p class="mt-1 text-sm text-muted">Дані скидаються після закриття перегляду.</p>
                    </div>
                    <x-button type="button" variant="secondary" data-preview-close autofocus>Закрити</x-button>
                </div>
                <div data-preview-slot></div>
                <template data-preview-template>
                    <div class="practice-preview">
                        @include('partials.practice.player', ['preview' => true, 'completed' => false])
                    </div>
                </template>
                <iframe data-preview-frame sandbox="allow-scripts" referrerpolicy="no-referrer" hidden
                    class="block h-[min(65dvh,42rem)] w-full rounded-xl border border-line bg-white" title="Практика в режимі перегляду"></iframe>
            </dialog>
        </form>
    </div>
@endcomponent
